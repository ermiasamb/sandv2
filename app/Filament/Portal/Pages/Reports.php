<?php
namespace App\Filament\Portal\Pages;
use App\Models\WorkOrder;
use Filament\Pages\Page;
class Reports extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chart-bar';
    protected string $view = 'filament.portal.pages.reports';
    public static function canAccess(): bool { return auth()->user()?->hasClientAccess() ?? false; }
    public function getOrders() { return WorkOrder::visibleTo(auth()->user())->whereIn('status', ['completed', 'verified', 'billed'])->with(['site', 'serviceType'])->latest()->paginate(25); }
}
