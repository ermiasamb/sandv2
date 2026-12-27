<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
class OperationsHeartbeat extends Command
{
    protected $signature = 'operations:heartbeat';
    protected $description = 'Record that the shared-host scheduler is running.';
    public function handle(): int
    {
        $previous = Cache::get('operations.cron.last_run'); $now = now(); Cache::put('operations.cron.last_run', $now->toIso8601String(), now()->addDay());
        if (! $previous || abs($now->diffInMinutes($previous)) > 5) Log::info('Operations cron heartbeat observed', ['observed_at' => $now->toIso8601String(), 'previous' => $previous]);
        $this->info($now->toIso8601String()); return self::SUCCESS;
    }
}
