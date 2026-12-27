<?php
namespace App\Console\Commands;
use App\Domain\Archive\ArchiveService;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
class ArchiveHistory extends Command
{
    protected $signature = 'archive:run {--cutoff=} {--limit=100}';
    protected $description = 'Copy and verify eligible closed history without purging live records.';
    public function handle(ArchiveService $service): int
    {
        $cutoff = $this->option('cutoff') ?: CarbonImmutable::today()->subMonthsNoOverflow(48)->toDateString();
        foreach (Organization::where('is_active', true)->get() as $organization) {
            $batch = $service->run(null, $organization, $cutoff, false, (int) $this->option('limit'));
            $this->info($batch->batch_number.' '.$batch->status.' copied='.$batch->copied_count.' verified='.$batch->verified_count.' failed='.$batch->failed_count);
        }
        return self::SUCCESS;
    }
}
