<?php
namespace App\Filament\Portal\Pages;
use App\Models\Asset;
use App\Models\Invoice;
use App\Models\Site;
use App\Models\WorkOrder;
use Filament\Pages\Dashboard as BaseDashboard;
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Client overview'; protected static ?string $navigationLabel = 'Dashboard'; protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-squares-2x2'; protected static ?int $navigationSort = 1; protected string $view = 'filament.portal.pages.dashboard';
    public function getViewData(): array { $user = auth()->user(); $orders = WorkOrder::visibleTo($user); return ['assetCount' => Asset::visibleTo($user)->count(), 'siteCount' => Site::visibleTo($user)->count(), 'openOrders' => (clone $orders)->whereIn('status', ['new', 'scheduled', 'assigned', 'in_progress', 'on_hold'])->count(), 'overdue' => (clone $orders)->whereIn('status', ['new', 'scheduled', 'assigned', 'in_progress', 'on_hold'])->whereDate('due_date', '<', now()->toDateString())->count(), 'outstanding' => $user->can('viewAny', Invoice::class) ? Invoice::visibleTo($user)->whereIn('status', ['draft', 'issued'])->count() : null]; }
}
