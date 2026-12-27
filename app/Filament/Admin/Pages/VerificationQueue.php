<?php
namespace App\Filament\Admin\Pages;
use App\Models\WorkOrder;
use Filament\Pages\Page;
class VerificationQueue extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-check-badge';
    protected static string | \UnitEnum | null $navigationGroup = 'Quality & billing';
    protected string $view = 'filament.admin.pages.verification-queue';
    public static function canAccess(): bool { return auth()->user()?->can('verify work orders') ?? false; }
    public function getOrders() { return WorkOrder::visibleTo(auth()->user())->where('status', 'completed')->with(['site', 'serviceType'])->orderBy('completed_at')->paginate(25); }
}
