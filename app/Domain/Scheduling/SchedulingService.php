<?php

namespace App\Domain\Scheduling;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Domain\Identity\ScopeGuard;
use App\Domain\Service\WorkOrders\WorkOrderService;
use App\Models\Asset;
use App\Models\Organization;
use App\Models\ScheduleBatch;
use App\Models\ScheduleBatchItem;
use App\Models\ServicePlan;
use App\Models\Site;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SchedulingService
{
    public function __construct(private WorkOrderService $orders, private RecordAudit $audit) {}

    public static function generationKey(ServicePlan $plan, ?int $siteId, ?int $assetId, string $due): string
    {
        return hash('sha256', implode('|', [$plan->uuid, $plan->service_type_id, $siteId ?? 'client', $assetId ?? 'site', $due]));
    }

    public function run(Organization $organization, ?User $actor, string $mode = 'preview', ?string $start = null, ?string $end = null): ScheduleBatch
    {
        if (! in_array($mode, ['preview', 'generate'], true)) throw new DomainException('Invalid schedule mode.');
        if ($actor) ScopeGuard::staff($actor, 'dispatch work orders');
        $start = CarbonImmutable::parse($start ?? now()->toDateString()); $end = CarbonImmutable::parse($end ?? $start->addDays(30)->toDateString());
        if ($end->lessThan($start)) throw new DomainException('The schedule window end must not precede its start.');
        $batch = ScheduleBatch::create(['organization_id' => $organization->id, 'batch_number' => 'SCH-'.date('Ymd-His').'-'.strtoupper(substr((string) Str::uuid(), 0, 6)), 'mode' => $mode, 'status' => 'running', 'window_start' => $start, 'window_end' => $end, 'generator_version' => '1', 'started_by' => $actor?->id, 'started_at' => now(), 'counts' => []]);
        $counts = array_fill_keys(['eligible', 'created', 'linked', 'blocked_by_manual', 'duplicate', 'requires_configuration', 'requires_review'], 0);

        foreach (ServicePlan::where('organization_id', $organization->id)->where('is_active', true)->whereBetween('next_due_date', [$start->toDateString(), $end->toDateString().' 23:59:59'])->with(['client', 'serviceType'])->get() as $plan) {
            $lead = $plan->generation_lead_days ?? ($plan->client->settings['generation_lead_days'] ?? null) ?? ($organization->settings['generation_lead_days'] ?? null);
            $due = $plan->next_due_date->toDateString();
            if ($lead === null) {
                $this->item($batch, $plan, $plan->site_id, $plan->asset_id, $due, 'requires_configuration', null, null, ['reason' => 'Configure generation lead days on the plan, client or organization.']); $counts['requires_configuration']++; continue;
            }
            if (CarbonImmutable::today()->addDays((int) $lead)->lessThan(CarbonImmutable::parse($due))) continue;
            $groups = $this->groups($plan); $advance = false;
            foreach ($groups as $siteId => $assetIds) {
                $site = $siteId ? Site::find($siteId) : null;
                if (! $site) { $this->item($batch, $plan, null, null, $due, 'requires_review', null, null, ['reason' => 'A plan without an outlet requires a reviewed site assignment.']); $counts['requires_review']++; continue; }
                $assets = $assetIds ?: [null];
                $keys = array_map(fn ($assetId) => self::generationKey($plan, $site->id, $assetId, $due), $assets);
                $existing = ScheduleBatchItem::whereIn('committed_key', $keys)->whereNotNull('work_order_id')->with('workOrder')->first();
                if ($existing) {
                    foreach ($assets as $assetId) { $this->item($batch, $plan, $site->id, $assetId, $due, 'duplicate', $existing->work_order_id, null, ['existing_batch' => $existing->schedule_batch_id]); $counts['duplicate']++; }
                    continue;
                }
                $matches = $this->orders->matches($site, $plan->serviceType, array_filter($assetIds), $due, $plan->matching_window_days ?? (int) ($plan->client->settings['matching_window_days'] ?? $organization->settings['matching_window_days'] ?? 0));
                $manual = $matches->first(fn ($order) => $order->origin === 'manual');
                if ($manual) {
                    foreach ($assets as $assetId) { $this->item($batch, $plan, $site->id, $assetId, $due, 'blocked_by_manual', null, $manual->id, ['manual_number' => $manual->number, 'reason' => 'Equivalent active manual demand takes precedence.']); $counts['blocked_by_manual']++; }
                    if ($mode === 'generate') $advance = true;
                    continue;
                }
                if ($mode === 'preview') {
                    foreach ($assets as $assetId) { $this->item($batch, $plan, $site->id, $assetId, $due, 'eligible', null, null, ['asset_ids' => $assetIds]); $counts['eligible']++; }
                    continue;
                }
                $result = DB::transaction(function () use ($plan, $site, $assetIds, $assets, $due, $batch, $actor): array {
                    ServicePlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
                    $existing = ScheduleBatchItem::whereIn('committed_key', array_map(fn ($assetId) => self::generationKey($plan, $site->id, $assetId, $due), $assets))->whereNotNull('work_order_id')->first();
                    if ($existing) return ['work_order' => $existing->workOrder, 'matched' => $existing->workOrder, 'warnings' => ['generation_duplicate']];
                    $created = $this->orders->create($actor, ['site_id' => $site->id, 'service_type_id' => $plan->service_type_id, 'asset_ids' => $assetIds, 'due_date' => $due, 'service_plan_id' => $plan->id, 'schedule_batch_id' => $batch->id, 'matching_window_days' => $plan->matching_window_days, 'description' => $plan->name], 'scheduler', 'scheduler');
                    if ($created['work_order']) foreach ($assets as $index => $assetId) $this->item($batch, $plan, $site->id, $assetId, $due, $index === 0 ? 'created' : 'linked', $created['work_order']->id, null, ['asset_ids' => $assetIds], self::generationKey($plan, $site->id, $assetId, $due));
                    return $created;
                });
                if (! $result['work_order']) {
                    foreach ($assets as $assetId) { $this->item($batch, $plan, $site->id, $assetId, $due, 'blocked_by_manual', null, $result['matched']?->id, ['reason' => 'Manual demand won the concurrent transaction.']); $counts['blocked_by_manual']++; }
                    $advance = true; continue;
                }
                if (in_array('generation_duplicate', $result['warnings'], true)) {
                    foreach ($assets as $assetId) { $this->item($batch, $plan, $site->id, $assetId, $due, 'duplicate', $result['work_order']->id, null, ['reason' => 'Generation key already committed.']); $counts['duplicate']++; }
                    continue;
                }
                $counts['created']++; $counts['linked'] += max(0, count($assets) - 1); $advance = true;
            }
            if ($mode === 'generate' && $advance) $this->advance($plan);
        }

        $batch->update(['status' => 'completed', 'completed_at' => now(), 'completed_by' => $actor?->id, 'counts' => $counts, 'summary' => ['lead_configured' => $organization->settings['generation_lead_days'] ?? null, 'mode' => $mode]]);
        $this->audit->handle($actor, 'schedule.batch_completed', 'scheduler', $batch, null, $counts);
        return $batch->fresh();
    }

    private function groups(ServicePlan $plan): array
    {
        if ($plan->asset_id) { $asset = Asset::find($plan->asset_id); return $asset?->site_id ? [$asset->site_id => [$asset->id]] : []; }
        if ($plan->site_id) return [$plan->site_id => Asset::where('client_id', $plan->client_id)->where('site_id', $plan->site_id)->where('status', 'active')->pluck('id')->all()];
        $groups = [];
        foreach (Asset::where('client_id', $plan->client_id)->whereNotNull('site_id')->where('status', 'active')->get() as $asset) $groups[$asset->site_id][] = $asset->id;
        return $groups ?: [0 => []];
    }

    private function item(ScheduleBatch $batch, ServicePlan $plan, ?int $siteId, ?int $assetId, string $due, string $result, ?int $workOrderId, ?int $matched, array $diagnostics, ?string $committed = null): void
    {
        ScheduleBatchItem::create(['schedule_batch_id' => $batch->id, 'service_plan_id' => $plan->id, 'site_id' => $siteId, 'asset_id' => $assetId, 'due_date' => $due, 'generation_key' => self::generationKey($plan, $siteId, $assetId, $due), 'committed_key' => $committed, 'result' => $result, 'work_order_id' => $workOrderId, 'matched_work_order_id' => $matched, 'diagnostics' => $diagnostics]);
    }

    private function advance(ServicePlan $plan): void
    {
        $date = CarbonImmutable::parse($plan->next_due_date);
        $next = match ($plan->interval_unit) { 'days' => $date->addDays($plan->interval_count), 'weeks' => $date->addWeeks($plan->interval_count), 'months' => $date->addMonths($plan->interval_count), default => throw new DomainException('Unsupported service interval unit.') };
        $plan->update(['next_due_date' => $next]);
    }
}
