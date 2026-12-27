<?php
namespace App\Filament\Admin\Pages;
use App\Models\ArchiveRecord;
use App\Models\WorkOrder;
use App\Models\WorkOrderArchiveIndex;
use Filament\Pages\Page;
class HistorySearch extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-magnifying-glass';
    protected static string | \UnitEnum | null $navigationGroup = 'Administration';
    protected string $view = 'filament.admin.pages.history-search';
    public string $search = '';
    public ?array $archive = null;
    public static function canAccess(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public function getLive() { return WorkOrder::visibleTo(auth()->user())->when($this->search, fn ($q) => $q->where('number', 'like', '%'.$this->search.'%'))->latest()->limit(25)->get(); }
    public function getArchived() { return WorkOrderArchiveIndex::visibleTo(auth()->user())->when($this->search, fn ($q) => $q->where('work_order_number', 'like', '%'.$this->search.'%'))->latest()->limit(25)->get(); }
    public function openArchive(string $uuid): void
    {
        $index = WorkOrderArchiveIndex::visibleTo(auth()->user())->where('work_order_uuid', $uuid)->firstOrFail();
        $record = ArchiveRecord::where('uuid', $index->locator)->firstOrFail();
        $this->archive = ['uuid' => $index->work_order_uuid, 'number' => $index->work_order_number, 'payload' => $record->payload];
    }
}
