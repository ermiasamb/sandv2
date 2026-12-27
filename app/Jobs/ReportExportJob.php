<?php
namespace App\Jobs;
use App\Domain\Reporting\ReportService;
use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
class ReportExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 3; public int $timeout = 40;
    public function __construct(public int $exportId) {}
    public function handle(ReportService $service): void { $export = ReportExport::find($this->exportId); if (! $export || $export->status === 'completed') return; $actor = User::find($export->requested_by); if (! $actor) { $export->update(['status' => 'failed', 'error' => 'Requester no longer exists.']); return; } $service->fill($actor, $export); }
    public function failed(\Throwable $exception): void { ReportExport::whereKey($this->exportId)->update(['status' => 'failed', 'error' => $exception->getMessage()]); }
}
