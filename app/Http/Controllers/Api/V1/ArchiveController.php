<?php
namespace App\Http\Controllers\Api\V1;
use App\Domain\Archive\ArchiveService;
use App\Http\Resources\Api\V1\ArchiveIndexResource;
use App\Models\ArchiveRecord;
use App\Models\WorkOrderArchiveIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class ArchiveController
{
    public function index(Request $request) { abort_unless($request->user()->hasStaffAccess() || $request->user()->hasClientAccess(), 403); return ArchiveIndexResource::collection(WorkOrderArchiveIndex::visibleTo($request->user())->latest()->paginate(25)); }
    public function show(Request $request, string $uuid)
    {
        $index = WorkOrderArchiveIndex::visibleTo($request->user())->where('work_order_uuid', $uuid)->firstOrFail();
        $record = ArchiveRecord::where('uuid', $index->locator)->firstOrFail();
        $payload = $record->payload;
        if (! $request->user()->hasStaffAccess()) $payload = $this->clientPayload($payload);
        return response()->json(['data' => ['uuid' => $index->work_order_uuid, 'number' => $index->work_order_number, 'read_only' => true, 'payload' => $payload]]);
    }
    public function attachment(Request $request, string $uuid, string $attachment)
    {
        abort_unless($request->user()->hasStaffAccess(), 403);
        $index = WorkOrderArchiveIndex::visibleTo($request->user())->where('work_order_uuid', $uuid)->firstOrFail(); $record = ArchiveRecord::where('uuid', $index->locator)->firstOrFail(); $file = ArchiveService::attachment($record->payload, $attachment); abort_unless($file && isset($file['archive_path']), 404);
        $disk = Storage::disk($file['archive_disk'] ?? 'archive'); abort_unless($disk->exists($file['archive_path']), 404); $stream = $disk->readStream($file['archive_path']); if (! is_resource($stream)) abort(404); $hash = hash_init('sha256'); hash_update_stream($hash, $stream); fclose($stream); abort_unless(hash_final($hash) === $file['checksum'], 409);
        return $disk->download($file['archive_path'], $file['original_name'] ?? 'evidence', ['Content-Type' => $file['mime'] ?? 'application/octet-stream', 'Cache-Control' => 'private, no-store']);
    }
    private function clientPayload(array $payload): array
    {
        $fields = ['uuid', 'number', 'status', 'due_date', 'completed_at', 'verified_at', 'description', 'assets', 'visits', 'histories'];
        $safe = array_intersect_key($payload, array_flip($fields));
        $safe['assets'] = $this->filterRows($payload['assets'] ?? [], ['uuid', 'asset_number', 'name', 'status']);
        $safe['visits'] = $this->filterRows($payload['visits'] ?? [], ['uuid', 'checked_in_at', 'checked_out_at', 'outcome']);
        $safe['histories'] = $this->filterRows($payload['histories'] ?? [], ['from_status', 'to_status', 'changed_at']);
        return $safe;
    }
    private function filterRows(array $rows, array $fields): array
    {
        return array_values(array_map(fn ($row) => is_array($row) ? array_intersect_key($row, array_flip($fields)) : [], $rows));
    }
}
