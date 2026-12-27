<?php
namespace App\Domain\Reporting;
use App\Domain\DomainException;
use App\Domain\Identity\ScopeGuard;
use App\Jobs\ReportExportJob;
use App\Models\Charge;
use App\Models\ReportExport;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Storage;
class ReportService
{
    public function export(User $actor, string $type): ReportExport
    {
        ScopeGuard::staff($actor); if (! in_array($type, ['work_orders', 'service_requests', 'billing'], true)) throw new DomainException('Unsupported report.'); if ($type === 'billing' && ! $actor->can('view invoices')) throw new DomainException('You cannot export billing data.', 403);
        $export = ReportExport::create(['organization_id' => $actor->organization_id, 'requested_by' => $actor->id, 'type' => $type, 'status' => 'queued']);
        if ($this->query($actor, $type)->count() > 500) { ReportExportJob::dispatch($export->id); return $export; }
        return $this->fill($actor, $export);
    }
    public function fill(User $actor, ReportExport $export): ReportExport
    {
        if ($export->status === 'completed') return $export;
        if (! ReportExport::whereKey($export->id)->visibleTo($actor)->exists()) throw new DomainException('This export is outside your authorized scope.', 403);
        $type = $export->type; $export->update(['status' => 'running']); $stream = fopen('php://temp', 'w+'); $query = $this->query($actor, $type);
        $header = match ($type) { 'work_orders' => ['number', 'client', 'outlet', 'service', 'status', 'priority', 'origin', 'due_date', 'completed_at', 'verified_at'], 'service_requests' => ['number', 'client', 'outlet', 'subject', 'priority', 'status'], 'billing' => ['work_order', 'invoice', 'quantity', 'unit_price', 'tax', 'amount', 'currency', 'status'] };
        fputcsv($stream, $header); $rows = 0;
        foreach ($query->lazyById(250) as $record) { $row = match ($type) { 'work_orders' => [$record->number, $record->client?->name, $record->site?->name, $record->serviceType?->name, $record->status, $record->priority, $record->origin, $record->due_date?->toDateString(), $record->completed_at?->toIso8601String(), $record->verified_at?->toIso8601String()], 'service_requests' => [$record->request_number, $record->client?->name, $record->site?->name, $record->subject, $record->priority, $record->status], 'billing' => [$record->workOrder?->number, $record->invoice?->number, $record->quantity, $record->unit_price, $record->tax, $record->amount, $record->currency, $record->status] }; fputcsv($stream, array_map(fn ($value) => is_string($value) && preg_match('/^[=+@-]/', $value) ? "'".$value : $value, $row)); $rows++; }
        rewind($stream); $path = 'reports/'.$export->uuid.'.csv'; Storage::disk('evidence')->put($path, $stream); fclose($stream); $export->update(['status' => 'completed', 'path' => $path, 'row_count' => $rows]); return $export;
    }
    private function query(User $actor, string $type) { return match ($type) { 'work_orders' => WorkOrder::visibleTo($actor)->with(['client', 'site', 'serviceType']), 'service_requests' => ServiceRequest::visibleTo($actor)->with(['client', 'site']), 'billing' => Charge::visibleTo($actor)->with(['workOrder', 'invoice']) }; }
}
