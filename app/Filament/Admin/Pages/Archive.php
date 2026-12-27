<?php
namespace App\Filament\Admin\Pages;
use App\Domain\Archive\ArchiveService;
use App\Domain\DomainException;
use App\Models\ArchiveBatch;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
class Archive extends Page implements HasActions
{
    use InteractsWithActions;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';
    protected static string | \UnitEnum | null $navigationGroup = 'Administration';
    protected string $view = 'filament.admin.pages.archive';
    public static function canAccess(): bool { return auth()->user()?->can('manage settings') ?? false; }
    protected function getHeaderActions(): array { return [Action::make('archive')->schema([DatePicker::make('cutoff')->required()->default(now()->subMonthsNoOverflow(48)->toDateString())->maxDate(now()->subMonthsNoOverflow(48)->toDateString())])->action(function (array $data): void { try { $batch = app(ArchiveService::class)->run(auth()->user(), auth()->user()->organization, $data['cutoff']); Notification::make()->title('Archive verified: '.$batch->verified_count.' records')->body($batch->failed_count ? $batch->failed_count.' records failed; see the archive manifest.' : 'Copy-and-verify only; live rows were preserved.')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } })]; }
    public function getBatches() { return ArchiveBatch::visibleTo(auth()->user())->latest()->limit(20)->get(); }
}
