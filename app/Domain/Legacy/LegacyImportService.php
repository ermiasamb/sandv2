<?php
namespace App\Domain\Legacy;
use App\Domain\DomainException;
use App\Domain\Identity\ScopeGuard;
use App\Models\LegacyImport;
use App\Models\LegacyRecord;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
final class LegacyImportService
{
    public function import(User $actor, UploadedFile $file, bool $dryRun = true): LegacyImport
    {
        ScopeGuard::staff($actor, 'manage settings');
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'json'], true) || $file->getSize() > 10 * 1024 * 1024) throw new DomainException('Use CSV or JSON no larger than 10 MB.');
        $import = LegacyImport::create(['organization_id' => $actor->organization_id, 'source' => 'legacy', 'filename' => $file->getClientOriginalName(), 'status' => 'running', 'dry_run' => $dryRun]);
        try { $rows = $extension === 'json' ? json_decode(file_get_contents($file->getRealPath()), true, 512, JSON_THROW_ON_ERROR) : $this->csv($file); } catch (\JsonException $e) { $import->update(['status' => 'failed', 'summary' => ['error' => 'Invalid JSON.']]); throw new DomainException('The file is not valid JSON.', 422); }
        if (! is_iterable($rows) || (is_array($rows) && ! array_is_list($rows))) { $import->update(['status' => 'failed']); throw new DomainException('The import must contain a list of records.', 422); }
        $processed = $duplicates = $exceptions = $imported = 0; $seen = $combinations = $serials = $counts = $warnings = [];
        foreach ($rows as $row) {
            $processed++;
            if (! is_array($row)) $row = ['raw' => $row];
            $checksum = hash('sha256', json_encode($row, JSON_THROW_ON_ERROR)); $id = trim((string) ($row['legacy_id'] ?? ''));
            $codes = $this->classify($row, $combinations, $serials, $actor);
            if ($id === '') { $id = 'missing:'.$checksum; $codes[] = 'missing_legacy_id'; }
            $existing = LegacyRecord::where('organization_id', $actor->organization_id)->where('source', 'legacy')->where('legacy_id', $id)->first();
            if ($existing || isset($seen[$id])) {
                $duplicates++; $codes[] = 'duplicate_legacy_id';
                if (($existing && $existing->checksum !== $checksum) || (isset($seen[$id]) && $seen[$id] !== $checksum)) $id = 'duplicate:'.$id.':'.$checksum;
                elseif ($existing || isset($seen[$id])) { $this->warn($warnings, $counts, $codes, $id, $processed); $exceptions += $codes ? 1 : 0; continue; }
            }
            $seen[$id] = $checksum; $codes = array_values(array_unique($codes));
            if ($codes) $exceptions++;
            $this->warn($warnings, $counts, $codes, $id, $processed);
            if (! $dryRun) {
                DB::transaction(function () use ($actor, $import, $id, $checksum, $row, $codes): void {
                    LegacyRecord::firstOrCreate(['organization_id' => $actor->organization_id, 'source' => 'legacy', 'legacy_id' => $id], ['legacy_import_id' => $import->id, 'checksum' => $checksum, 'payload' => $row, 'status' => 'review', 'exception_code' => $codes[0] ?? 'mapping_required', 'message' => $codes ? implode(', ', $codes).'; staged for explicit mapping.' : 'Staged for explicit field mapping; no canonical entity was created.']);
                }); $imported++;
            }
        }
        $import->update(['status' => 'completed', 'processed' => $processed, 'imported' => $imported, 'exceptions' => $exceptions, 'duplicates' => $duplicates, 'summary' => ['dry_run' => $dryRun, 'mapping' => 'Not supplied; canonical import is disabled until explicit mapping is provided.', 'exception_counts' => $counts, 'warnings' => $warnings]]);
        return $import;
    }
    private function csv(UploadedFile $file): \Generator
    {
        $handle = fopen($file->getRealPath(), 'r'); $header = fgetcsv($handle, null, ',', '"', ''); if (! $header) { fclose($handle); return; }
        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) { if (count($header) === count($row)) yield array_combine($header, $row); else { $mapped = array_combine(array_slice($header, 0, min(count($header), count($row))), array_slice($row, 0, count($header))); yield array_merge($mapped ?: [], ['raw' => $row, 'malformed_columns' => true]); } }
        fclose($handle);
    }
    private function classify(array $row, array &$combinations, array &$serials, User $actor): array
    {
        $codes = []; $source = strtolower((string) ($row['source_table'] ?? $row['table'] ?? $row['source'] ?? ''));
        $outlet = $this->value($row, ['outlet_id', 'site_id', 'branch_id']); $asset = $this->value($row, ['asset_id', 'machine_id']); $service = $this->value($row, ['service_type_id', 'service_type', 'type']); $due = $this->value($row, ['due_date', 'service_date', 'date']); $serial = $this->value($row, ['serial_number', 'serial', 'machine_serial']);
        if ($source === '') $codes[] = 'unclear_origin';
        if ($source === 'job' && $outlet === null) $codes[] = 'missing_outlet_link';
        if (($source === 'job_scheduler' || $source === 'scheduler') && $outlet !== null && $asset !== null && $service !== null && $due !== null) { $key = hash('sha256', implode('|', [$outlet, $asset, $service, $due])); if (isset($combinations[$key])) $codes[] = 'repeated_scheduler_combination'; $combinations[$key] = true; }
        if ($serial !== null) { if (isset($serials[$serial]) || LegacyRecord::where('organization_id', $actor->organization_id)->where(fn ($q) => $q->where('payload->serial_number', $serial)->orWhere('payload->serial', $serial)->orWhere('payload->machine_serial', $serial))->exists()) $codes[] = 'duplicate_serial'; $serials[$serial] = true; }
        if (($row['job_id'] ?? null) && ($row['scheduler_id'] ?? $row['job_scheduler_id'] ?? null)) $codes[] = 'job_scheduler_overlap';
        if (in_array($source, ['outlet', 'outlets', 'site', 'sites'], true) && (empty($row['latitude']) || empty($row['longitude']))) $codes[] = 'outlet_coordinate_gap';
        if (! empty($row['malformed_columns'])) $codes[] = 'malformed_columns';
        return $codes;
    }
    private function value(array $row, array $keys): ?string { foreach ($keys as $key) if (isset($row[$key]) && trim((string) $row[$key]) !== '') return (string) $row[$key]; return null; }
    private function warn(array &$warnings, array &$counts, array $codes, string $id, int $row): void { foreach ($codes as $code) { $counts[$code] = ($counts[$code] ?? 0) + 1; if (count($warnings) < 100) $warnings[] = ['row' => $row, 'legacy_id' => $id, 'code' => $code]; } }
}
