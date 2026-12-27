<?php
namespace App\Filament\Admin\Pages;
use App\Domain\DomainException;
use App\Domain\Reporting\ReportService;
use App\Models\ReportExport;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;
class Reports extends Page implements HasActions
{
    use InteractsWithActions;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chart-bar';
    protected static string | \UnitEnum | null $navigationGroup = 'Administration';
    protected string $view = 'filament.admin.pages.reports';
    public static function canAccess(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    protected function getHeaderActions(): array { return [Action::make('export')->schema([Select::make('type')->options(['work_orders' => 'Work orders', 'service_requests' => 'Service requests', 'billing' => 'Billing'])->required()])->action(function (array $data): void { try { $report = app(ReportService::class)->export(auth()->user(), $data['type']); Notification::make()->title($report->status === 'completed' ? 'Export completed' : 'Export queued')->body($report->uuid)->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } })]; }
    public function getExports() { return ReportExport::visibleTo(auth()->user())->latest()->limit(20)->get(); }
    public function download(string $uuid) { $report = ReportExport::visibleTo(auth()->user())->where('uuid', $uuid)->firstOrFail(); abort_unless($report->status === 'completed' && $report->path, 404); return Storage::disk('evidence')->download($report->path); }
}
