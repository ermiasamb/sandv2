<?php
namespace App\Filament\Admin\Pages;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Filament\Pages\Page;
class DispatchBoard extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-truck';
    protected static string | \UnitEnum | null $navigationGroup = 'Scheduling';
    protected static ?int $navigationSort = 4;
    protected string $view = 'filament.admin.pages.dispatch-board';
    public static function canAccess(): bool { return auth()->user()?->can('dispatch work orders') ?? false; }
    public string $filter = 'unassigned';
    public function getOrders() { $q = WorkOrder::visibleTo(auth()->user())->with(['site', 'serviceType'])->whereIn('status', ['new', 'scheduled', 'assigned', 'in_progress'])->where('dispatch_hold', false); if ($this->filter === 'unassigned') $q->whereDoesntHave('assignments', fn ($a) => $a->where('status', 'active')); if ($this->filter === 'assigned') $q->whereHas('assignments', fn ($a) => $a->where('status', 'active')); return $q->orderBy('due_date')->paginate(25); }
    public function getAssignments() { return WorkOrderAssignment::visibleTo(auth()->user())->where('status', 'active')->with(['workOrder', 'technician'])->orderBy('starts_at')->limit(50)->get(); }
}
