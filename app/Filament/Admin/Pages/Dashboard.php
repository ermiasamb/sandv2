<?php
namespace App\Filament\Admin\Pages;
use App\Models\Asset;
use App\Models\Client;
use App\Models\Site;
use App\Models\WorkOrder;
use App\Models\WorkOrderConflict;
use Filament\Pages\Dashboard as BaseDashboard;
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Operations overview';
    protected static ?string $navigationLabel = 'Dashboard';
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.admin.pages.dashboard';
    public function getViewData(): array
    {
        $user = auth()->user(); $orders = WorkOrder::visibleTo($user); $active = ['new', 'scheduled', 'assigned', 'in_progress', 'on_hold']; $heartbeat = \Illuminate\Support\Facades\Cache::get('operations.cron.last_run'); $cronHealth = $heartbeat ? (abs(now()->diffInMinutes($heartbeat)) <= 5 ? 'Healthy' : 'Stale') : 'Not observed';
        return ['assetCount' => Asset::where('organization_id', $user?->organization_id)->count(), 'clientCount' => Client::where('organization_id', $user?->organization_id)->count(), 'siteCount' => Site::where('organization_id', $user?->organization_id)->count(), 'criticalCount' => Asset::where('organization_id', $user?->organization_id)->where('is_critical', true)->count(), 'dueToday' => (clone $orders)->whereIn('status', $active)->whereDate('due_date', now()->toDateString())->count(), 'overdue' => (clone $orders)->whereIn('status', $active)->whereDate('due_date', '<', now()->toDateString())->count(), 'unassigned' => (clone $orders)->whereIn('status', $active)->whereDoesntHave('assignments', fn ($q) => $q->where('status', 'active'))->count(), 'conflicts' => WorkOrderConflict::visibleTo($user)->where('status', 'open')->count(), 'awaiting' => (clone $orders)->where('status', 'completed')->count(), 'failedJobs' => $user?->can('manage settings') ? \Illuminate\Support\Facades\DB::table('failed_jobs')->count() : 0, 'cronHealth' => $user?->can('manage settings') ? $cronHealth : 'Restricted', 'heartbeat' => $user?->can('manage settings') ? $heartbeat : null];
    }
}
