<?php
namespace App\Domain\Archive;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Domain\Identity\ScopeGuard;
use App\Models\ArchiveBatch;
use App\Models\ArchiveRecord;
use App\Models\Organization;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderArchiveIndex;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
class ArchiveService
{
    public function __construct(private RecordAudit $audit) {}
    public function run(?User $actor, Organization $organization, string $cutoff, bool $purge = false, int $limit = 100): ArchiveBatch
    {
        if ($actor) { ScopeGuard::staff($actor, 'manage settings'); if ($organization->id !== $actor->organization_id) throw new DomainException('Organization scope mismatch.', 403); }
        $requested = CarbonImmutable::parse($cutoff)->startOfDay(); $minimum = CarbonImmutable::today()->subMonthsNoOverflow(48);
        if ($requested->greaterThan($minimum)) throw new DomainException('The archive cutoff cannot include the most recent 48 rolling months.', 422);
        $eligible = WorkOrder::where('organization_id', $organization->id)->whereIn('status', ['verified', 'billed', 'cancelled'])->whereDate('updated_at', '<=', $requested->toDateString())->where('dispatch_hold', false)->whereNotExists(function ($q) { $q->selectRaw(1)->from('work_order_conflicts')->where('status', 'open')->whereRaw('(primary_work_order_id = work_orders.id OR secondary_work_order_id = work_orders.id)'); })->whereDoesntHave('visits', fn ($q) => $q->whereNull('checked_out_at'))->whereDoesntHave('charges', fn ($q) => $q->whereNotIn('status', ['paid', 'void']))->whereDoesntHave('attachments', fn ($q) => $q->whereNull('processed_at'))->whereDoesntHave('visits.attachments', fn ($q) => $q->whereNull('processed_at'))->whereNotIn('id', ArchiveRecord::select('work_order_id'));
        $count = $eligible->count(); $orders = (clone $eligible)->orderBy('id')->limit(max(1, min(1000, $limit)))->get();
        $batch = ArchiveBatch::create(['organization_id' => $organization->id, 'batch_number' => 'ARC-'.strtoupper((string) Str::uuid()), 'status' => 'running', 'cutoff_date' => $requested, 'selected_count' => $orders->count(), 'started_at' => now()]); $manifest = [];
        foreach ($orders as $order) {
            try {
                DB::transaction(function () use ($order, $batch, &$manifest): void {
                    $payload = $order->load(['client', 'site.area', 'serviceType', 'request', 'plan', 'batch', 'assets', 'visits.technicians', 'visits.attachments', 'histories', 'assignments.technician', 'assignments.assigner', 'charges.invoice', 'workOrderAssets.answers.item', 'workOrderAssets.checklistTemplate.items', 'reasons.reasonCode', 'conflicts.events', 'secondaryConflicts.events', 'attachments'])->toArray();
                    [$payload, $files] = $this->copyFiles($payload, $order->uuid);
                    $encoded = json_encode($payload, JSON_THROW_ON_ERROR); $checksum = hash('sha256', $encoded);
                    $record = ArchiveRecord::firstOrCreate(['work_order_id' => $order->id], ['archive_batch_id' => $batch->id, 'work_order_uuid' => $order->uuid, 'payload' => $payload, 'checksum' => $checksum, 'verified_at' => now()]);
                    if (hash('sha256', json_encode($record->payload, JSON_THROW_ON_ERROR)) !== $record->checksum) throw new DomainException('Archive checksum verification failed.', 409);
                    WorkOrderArchiveIndex::updateOrCreate(['work_order_uuid' => $order->uuid], ['organization_id' => $order->organization_id, 'client_id' => $order->client_id, 'site_id' => $order->site_id, 'work_order_number' => $order->number, 'service_date' => $order->due_date, 'locator' => $record->uuid, 'archived_at' => now()]);
                    $batch->increment('copied_count'); $batch->increment('verified_count'); $manifest[] = ['uuid' => $order->uuid, 'checksum' => $record->checksum, 'files' => $files];
                });
            } catch (\Throwable $exception) {
                $batch->increment('failed_count'); $manifest[] = ['uuid' => $order->uuid, 'error' => $exception->getMessage()]; Log::error('Archive copy failed', ['batch' => $batch->uuid, 'work_order' => $order->uuid, 'error' => $exception->getMessage()]);
            }
        }
        $batch->update(['status' => $count > $orders->count() || $batch->failed_count > 0 ? 'partial' : 'completed', 'manifest' => $manifest, 'completed_at' => now()]);
        $this->audit->handle($actor, 'archive.completed', $actor ? 'admin_panel' : 'scheduler', $batch, null, $batch->getAttributes());
        if ($purge) throw new DomainException('Archive copy and verification completed. Purge is disabled pending retention approval.', 409);
        return $batch->fresh();
    }

    private function copyFiles(array $payload, string $orderUuid): array
    {
        $files = [];
        foreach ($payload['attachments'] ?? [] as $i => $file) { $payload['attachments'][$i] = $this->copyFile($file, $orderUuid); $files[] = ['uuid' => $file['uuid'], 'checksum' => $file['checksum'], 'archive_path' => $payload['attachments'][$i]['archive_path']]; }
        foreach ($payload['visits'] ?? [] as $i => $visit) foreach ($visit['attachments'] ?? [] as $j => $file) { $payload['visits'][$i]['attachments'][$j] = $this->copyFile($file, $orderUuid); $files[] = ['uuid' => $file['uuid'], 'checksum' => $file['checksum'], 'archive_path' => $payload['visits'][$i]['attachments'][$j]['archive_path']]; }
        return [$payload, $files];
    }

    private function copyFile(array $file, string $orderUuid): array
    {
        $source = Storage::disk($file['disk']); $archive = Storage::disk('archive'); $target = 'evidence/'.$orderUuid.'/'.$file['uuid']; $temp = $target.'.tmp';
        if (! $source->exists($file['path']) || $this->hash($source, $file['path']) !== $file['checksum']) throw new DomainException('Evidence checksum verification failed for '.$file['uuid'].'.', 409);
        if ($archive->exists($target)) { if ($this->hash($archive, $target) !== $file['checksum']) throw new DomainException('Archive evidence checksum verification failed for '.$file['uuid'].'.', 409); }
        else {
            $stream = $source->readStream($file['path']); if (! is_resource($stream) || ! $archive->writeStream($temp, $stream)) { if (is_resource($stream)) fclose($stream); throw new DomainException('Could not copy evidence '.$file['uuid'].'.', 409); } fclose($stream);
            if ($this->hash($archive, $temp) !== $file['checksum'] || ! $archive->move($temp, $target)) throw new DomainException('Archive evidence copy verification failed for '.$file['uuid'].'.', 409);
        }
        $file['archive_disk'] = 'archive'; $file['archive_path'] = $target; return $file;
    }

    private function hash($disk, string $path): string
    {
        $stream = $disk->readStream($path); if (! is_resource($stream)) throw new DomainException('Could not read archive evidence.', 409); $hash = hash_init('sha256'); hash_update_stream($hash, $stream); fclose($stream); return hash_final($hash);
    }

    public static function attachment(array $payload, string $uuid): ?array
    {
        foreach ($payload['attachments'] ?? [] as $file) if (($file['uuid'] ?? null) === $uuid) return $file;
        foreach ($payload['visits'] ?? [] as $visit) foreach ($visit['attachments'] ?? [] as $file) if (($file['uuid'] ?? null) === $uuid) return $file;
        return null;
    }
}
