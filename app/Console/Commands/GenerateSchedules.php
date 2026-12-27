<?php
namespace App\Console\Commands;
use App\Domain\Scheduling\SchedulingService;
use App\Models\Organization;
use Illuminate\Console\Command;
class GenerateSchedules extends Command
{
    protected $signature = 'schedules:generate {--preview} {--days=30}';
    protected $description = 'Generate service schedules for organizations with configured lead days.';
    public function handle(SchedulingService $scheduler): int { foreach (Organization::where('is_active', true)->get() as $organization) { $batch = $scheduler->run($organization, null, $this->option('preview') ? 'preview' : 'generate', now()->toDateString(), now()->addDays((int) $this->option('days'))->toDateString()); $this->info($batch->batch_number.' '.json_encode($batch->counts)); } return self::SUCCESS; }
}
