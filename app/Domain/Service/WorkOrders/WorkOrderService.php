<?php

namespace App\Domain\Service\WorkOrders;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Domain\Identity\Roles;
use App\Domain\Identity\ScopeGuard;
use App\Models\Asset;
use App\Models\ChecklistTemplate;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\Site;
use App\Models\StatusHistory;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAsset;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderConflict;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class WorkOrderService
{
    public function __construct(private RecordAudit $audit, private ConflictService $conflicts) {}

    public function create(?User $actor, array $data, string $origin = 'manual', string $channel = 'admin_panel'): array
    {
        if (! in_array($origin, ['manual', 'scheduler', 'integration', 'legacy_import'], true)) throw new DomainException('Invalid work-order origin.');
        if ($origin === 'manual' && (! $actor || ! $actor->hasStaffAccess() || ! $actor->can('create work orders'))) throw new DomainException('You cannot create manual work orders.', 403);
        $site = Site::findOrFail($data['site_id']);
        if ($actor) ScopeGuard::site($actor, $site);
        $service = ServiceType::findOrFail($data['service_type_id']);
        if ($service->organization_id !== $site->organization_id) throw new DomainException('The service type belongs to another organization.', 403);
        if (! empty($data['service_request_id'])) { $request = ServiceRequest::whereKey($data['service_request_id'])->firstOrFail(); if ($request->site_id !== $site->id || $request->organization_id !== $site->organization_id || $request->status !== 'new') throw new DomainException('The service request is invalid or already converted.', 409); }
        if (! in_array($data['priority'] ?? 'normal', ['emergency', 'high', 'normal', 'low'], true)) throw new DomainException('Invalid priority.');
        $assetIds = array_values(array_unique(array_map('intval', $data['asset_ids'] ?? [])));
        foreach (Asset::whereIn('id', $assetIds)->get() as $asset) if ($actor) ScopeGuard::asset($actor, $asset, $site); else if ($asset->site_id !== $site->id || $asset->client_id !== $site->client_id) throw new DomainException('Asset scope does not match the plan.');
        if (count($assetIds) !== Asset::whereIn('id', $assetIds)->count()) throw new DomainException('One or more assets do not exist.');
        $due = $data['due_date'] ?? now()->toDateString();
        $window = $this->matchingWindow($data['matching_window_days'] ?? null, $site);

        return DB::transaction(function () use ($actor, $data, $origin, $channel, $site, $service, $assetIds, $due, $window): array {
            Site::whereKey($site->id)->lockForUpdate()->firstOrFail();
            $matches = $this->matches($site, $service, $assetIds, $due, $window);
            $manual = $matches->first(fn (WorkOrder $order) => $order->origin === 'manual');
            if ($origin === 'scheduler' && $manual) return ['work_order' => null, 'matched' => $manual, 'warnings' => ['blocked_by_manual']];
            if ($origin === 'scheduler' && ($existing = $matches->first(fn (WorkOrder $order) => $order->origin === 'scheduler' && $order->service_plan_id === ($data['service_plan_id'] ?? null)))) return ['work_order' => $existing, 'matched' => $existing, 'warnings' => ['generation_duplicate']];

            $order = WorkOrder::create([
                'organization_id' => $site->organization_id, 'client_id' => $site->client_id, 'site_id' => $site->id, 'service_type_id' => $service->id,
                'service_request_id' => $data['service_request_id'] ?? null, 'service_plan_id' => $data['service_plan_id'] ?? null, 'schedule_batch_id' => $data['schedule_batch_id'] ?? null,
                'number' => 'WO-'.date('Y').'-'.strtoupper(substr((string) Str::uuid(), 0, 8)), 'origin' => $origin, 'source_channel' => $channel,
                'priority' => $data['priority'] ?? 'normal', 'status' => 'new', 'conflict_state' => 'none', 'dispatch_hold' => false,
                'description' => $data['description'] ?? null, 'internal_notes' => $data['internal_notes'] ?? null, 'due_date' => $due,
                'scheduled_start' => $data['scheduled_start'] ?? null, 'scheduled_end' => $data['scheduled_end'] ?? null, 'created_by' => $actor?->id,
                'billing_status' => 'pending',
            ]);
            foreach ($assetIds as $assetId) {
                $asset = Asset::findOrFail($assetId);
                $template = ChecklistTemplate::where('organization_id', $site->organization_id)->where('is_active', true)->where(fn ($q) => $q->whereNull('service_type_id')->orWhere('service_type_id', $service->id))->where(fn ($q) => $q->whereNull('category_id')->orWhere('category_id', $asset->category_id))->where(fn ($q) => $q->whereNull('client_id')->orWhere('client_id', $site->client_id))->orderByDesc('version')->first();
                if ($template) $template->update(['locked_at' => $template->locked_at ?? now()]);
                WorkOrderAsset::create(['work_order_id' => $order->id, 'asset_id' => $assetId, 'checklist_template_id' => $template?->id]);
            }
            StatusHistory::create(['work_order_id' => $order->id, 'from_status' => null, 'to_status' => 'new', 'actor_id' => $actor?->id, 'source' => $channel, 'changed_at' => now()]);
            $warnings = [];
            foreach ($matches as $match) {
                if ($origin === 'manual' && $match->origin === 'scheduler') {
                    $match->update(['dispatch_hold' => true, 'hold_reason' => 'Manual work order takes precedence for equivalent demand.', 'conflict_state' => 'open']);
                    $order->update(['conflict_state' => 'open']);
                    $this->conflicts->record($order, $match, 'duplicate_demand', $this->comparison($order, $match, $assetIds, $window), $actor);
                    $warnings[] = 'A generated work order was preserved and placed on dispatch hold.';
                } elseif ($origin === 'manual' && $match->origin === 'manual') {
                    $match->update(['dispatch_hold' => true, 'hold_reason' => 'Manual/manual demand collision requires dispatcher review.', 'conflict_state' => 'open']);
                    $order->update(['dispatch_hold' => true, 'hold_reason' => 'Manual/manual demand collision requires dispatcher review.', 'conflict_state' => 'open']);
                    $this->conflicts->record($order, $match, 'manual_manual', $this->comparison($order, $match, $assetIds, $window), $actor);
                    $warnings[] = 'Another manual work order matches; both were preserved and held for review.';
                }
            }
            if (! empty($data['service_request_id'])) ServiceRequest::whereKey($data['service_request_id'])->update(['status' => 'converted']);
            $this->audit->handle($actor, 'work_order.created', $channel, $order, null, $order->getAttributes());
            return ['work_order' => $order->fresh(), 'matched' => null, 'warnings' => $warnings];
        });
    }

    public function preview(User $actor, array $data): Collection
    {
        $site = Site::findOrFail($data['site_id']); ScopeGuard::site($actor, $site); $service = ServiceType::findOrFail($data['service_type_id']);
        if ($service->organization_id !== $site->organization_id) throw new DomainException('The service type belongs to another organization.', 403);
        $assetIds = array_map('intval', $data['asset_ids'] ?? []); foreach (Asset::whereIn('id', $assetIds)->get() as $asset) ScopeGuard::asset($actor, $asset, $site);
        return $this->matches($site, $service, $assetIds, $data['due_date'] ?? now()->toDateString(), $this->matchingWindow($data['matching_window_days'] ?? null, $site));
    }

    public function matches(Site $site, ServiceType $service, array $assetIds, string $due, int $window): Collection
    {
        $date = CarbonImmutable::parse($due);
        $groups = $service->matching_group ? ServiceType::where('organization_id', $site->organization_id)->where('matching_group', $service->matching_group)->pluck('id') : collect([$service->id]);
        return WorkOrder::where('organization_id', $site->organization_id)->where('client_id', $site->client_id)->where('site_id', $site->id)
            ->whereIn('service_type_id', $groups)->whereIn('status', WorkOrderState::ACTIVE)->whereBetween('due_date', [$date->subDays($window)->toDateString(), $date->addDays($window)->toDateString().' 23:59:59'])
            ->where(function ($query) use ($assetIds): void {
                if ($assetIds) $query->whereHas('assets', fn ($q) => $q->whereIn('assets.id', $assetIds))->orWhereDoesntHave('assets');
                else $query->whereDoesntHave('assets');
            })->with(['assets', 'serviceType', 'plan', 'batch'])->get();
    }

    public function transition(User $actor, WorkOrder $order, string $to, ?string $reason = null, string $source = 'admin_panel', ?string $expected = null): WorkOrder
    {
        ScopeGuard::staff($actor); ScopeGuard::site($actor, $order->site);
        if ($to === 'cancelled' && ! $actor->can('dispatch work orders') && ! $actor->can('resolve conflicts')) throw new DomainException('You cannot cancel this work order.', 403);
        if ($to === 'verified') ScopeGuard::staff($actor, 'verify work orders');
        if ($to === 'billed') ScopeGuard::staff($actor, 'manage billing');
        if (in_array($to, ['scheduled', 'assigned', 'in_progress'], true) && ! $actor->can('dispatch work orders') && ! $actor->hasRole(Roles::TECHNICIAN)) throw new DomainException('You cannot dispatch this work order.', 403);
        if (in_array($to, ['cancelled', 'on_hold'], true) && trim((string) $reason) === '') throw new DomainException('A reason is required for cancellation or hold.');

        return DB::transaction(function () use ($actor, $order, $to, $reason, $source, $expected): WorkOrder {
            $order = WorkOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($expected && $order->status !== $expected) throw new DomainException('The work order changed since it was loaded. Refresh before retrying.', 409);
            WorkOrderState::assert($order->status, $to);
            $openConflict = WorkOrderConflict::where('status', 'open')->where(fn ($q) => $q->where('primary_work_order_id', $order->id)->orWhere('secondary_work_order_id', $order->id))->exists();
            if ($order->dispatch_hold && $openConflict && in_array($to, ['new', 'scheduled', 'assigned', 'in_progress'], true)) throw new DomainException('This work order is on dispatch hold for an open conflict.', 409);
            if ($order->dispatch_hold && $order->status !== 'on_hold' && in_array($to, ['scheduled', 'assigned', 'in_progress'], true)) throw new DomainException('This work order is on dispatch hold.', 409);
            if ($actor->hasRole(Roles::TECHNICIAN) && ! $actor->hasRole(Roles::ADMIN) && in_array($to, ['in_progress', 'completed'], true) && ! $order->assignments()->where('technician_id', $actor->id)->where('status', 'active')->exists()) throw new DomainException('You are not actively assigned to this work order.', 403);
            if ($to === 'verified') app(\App\Domain\Checklists\ChecklistService::class)->assertComplete($order);
            $before = $order->getAttributes();
            $updates = ['status' => $to];
            if ($to === 'completed') $updates['completed_at'] = now();
            if ($to === 'verified') $updates += ['verified_at' => now(), 'verified_by' => $actor->id];
            if ($to === 'on_hold') $updates += ['dispatch_hold' => true, 'hold_reason' => $reason];
            if (in_array($to, ['scheduled', 'assigned', 'in_progress'], true) || ($to === 'new' && $order->status === 'on_hold')) $updates += ['dispatch_hold' => false, 'hold_reason' => null];
            $order->update($updates);
            StatusHistory::create(['work_order_id' => $order->id, 'from_status' => $before['status'], 'to_status' => $to, 'actor_id' => $actor->id, 'source' => $source, 'reason' => $reason, 'changed_at' => now()]);
            $this->audit->handle($actor, 'work_order.status_changed', $source, $order, $before, $order->getAttributes(), $reason);
            if ($to === 'verified') app(\App\Domain\Billing\BillingService::class)->createCharges($order, $actor);
            return $order->fresh();
        });
    }

    public function assign(User $actor, WorkOrder $order, int $technicianId, string $start, string $end, bool $replace = false): WorkOrderAssignment
    {
        ScopeGuard::staff($actor, 'dispatch work orders'); ScopeGuard::site($actor, $order->site);
        if ($order->dispatch_hold && ! ($replace && $actor->can('resolve conflicts'))) throw new DomainException('This work order is on dispatch hold.', 409);
        $technician = User::findOrFail($technicianId);
        if (! $technician->hasStaffAccess() || ! $technician->hasRole(Roles::TECHNICIAN) || $technician->organization_id !== $order->organization_id) throw new DomainException('Select an active technician in this organization.');
        $startAt = CarbonImmutable::parse($start); $endAt = CarbonImmutable::parse($end);
        if ($endAt->lessThanOrEqualTo($startAt)) throw new DomainException('The assignment end must be after its start.');

        $overlap = null;
        try {
            return DB::transaction(function () use ($actor, $order, $technician, $startAt, $endAt, $replace, &$overlap): WorkOrderAssignment {
                $order = WorkOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $overlap = WorkOrderAssignment::where('technician_id', $technician->id)->where('status', 'active')->where('work_order_id', '!=', $order->id)->where('starts_at', '<', $endAt)->where('ends_at', '>', $startAt)->with('workOrder')->first();
                if ($overlap) throw new DomainException('Technician is already assigned during this window; a resource conflict was recorded.', 409);
                if ($replace) $order->assignments()->where('status', 'active')->update(['status' => 'reassigned']);
                $assignment = WorkOrderAssignment::create(['work_order_id' => $order->id, 'technician_id' => $technician->id, 'assigned_by' => $actor->id, 'assigned_at' => now(), 'starts_at' => $startAt, 'ends_at' => $endAt, 'status' => 'active']);
                $order->update(['scheduled_start' => $startAt, 'scheduled_end' => $endAt]);
                if (! $order->dispatch_hold && ($order->status === 'new' || $order->status === 'scheduled')) $this->transition($actor, $order, 'assigned', null, 'dispatch');
                $this->audit->handle($actor, 'work_order.assigned', 'admin_panel', $order, null, $assignment->getAttributes());
                return $assignment;
            });
        } catch (DomainException $exception) {
            if ($overlap) {
                $order->update(['dispatch_hold' => true, 'hold_reason' => 'Technician resource overlap.', 'conflict_state' => 'open']);
                $overlap->workOrder->update(['dispatch_hold' => true, 'hold_reason' => 'Technician resource overlap.', 'conflict_state' => 'open']);
                $this->conflicts->record($order, $overlap->workOrder, 'resource_overlap', ['technician_id' => $technician->id, 'technician' => $technician->name, 'requested' => [$startAt->toIso8601String(), $endAt->toIso8601String()], 'existing' => [$overlap->starts_at?->toIso8601String(), $overlap->ends_at?->toIso8601String()]], $actor);
            }
            throw $exception;
        }
    }

    public function addReason(User $actor, WorkOrder $order, array $data): void
    {
        ScopeGuard::staff($actor); ScopeGuard::site($actor, $order->site);
        if (! in_array($data['type'] ?? '', ['request', 'failure', 'cancellation', 'hold'], true) || trim((string) ($data['notes'] ?? '')) === '') throw new DomainException('A reason type and note are required.', 422);
        if (! empty($data['reason_code_id']) && ! \App\Models\ReasonCode::visibleTo($actor)->whereKey($data['reason_code_id'])->exists()) throw new DomainException('The reason code is outside your scope.', 403);
        $reason = $order->reasons()->create(['reason_code_id' => $data['reason_code_id'] ?? null, 'type' => $data['type'], 'notes' => $data['notes']]);
        $this->audit->handle($actor, 'work_order.reason_recorded', 'admin_panel', $order, null, $reason->getAttributes(), $data['notes']);
    }

    private function matchingWindow(?int $override, Site $site): int
    {
        if ($override !== null) return max(0, $override);
        $client = $site->client; $organization = $site->organization;
        return max(0, (int) ($client?->settings['matching_window_days'] ?? $organization?->settings['matching_window_days'] ?? 0));
    }

    private function comparison(WorkOrder $primary, WorkOrder $secondary, array $assetIds, int $window): array
    {
        return ['criteria' => ['client_id' => $primary->client_id, 'site_id' => $primary->site_id, 'service_type_id' => $primary->service_type_id, 'asset_ids' => $assetIds, 'matching_window_days' => $window], 'primary' => $this->summary($primary), 'secondary' => $this->summary($secondary)];
    }

    private function summary(WorkOrder $order): array
    {
        return ['uuid' => $order->uuid, 'number' => $order->number, 'origin' => $order->origin, 'source_channel' => $order->source_channel, 'priority' => $order->priority, 'status' => $order->status, 'due_date' => $order->due_date?->toDateString(), 'scheduled_start' => $order->scheduled_start?->toIso8601String(), 'scheduled_end' => $order->scheduled_end?->toIso8601String(), 'asset_ids' => $order->assets()->pluck('assets.id')->all(), 'service_plan_id' => $order->service_plan_id, 'schedule_batch_id' => $order->schedule_batch_id];
    }
}
