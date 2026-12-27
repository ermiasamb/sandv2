<?php
namespace App\Filament\Admin\Pages;
use App\Domain\DomainException;
use App\Domain\Scheduling\SchedulingService;
use App\Models\ScheduleBatch;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
class Scheduler extends Page implements HasActions
{
    use InteractsWithActions;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-calendar';
    protected static string | \UnitEnum | null $navigationGroup = 'Scheduling';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Schedule batches';
    protected string $view = 'filament.admin.pages.scheduler';
    public static function canAccess(): bool { return auth()->user()?->can('dispatch work orders') ?? false; }
    protected function getHeaderActions(): array { return [Action::make('preview')->schema([DatePicker::make('start')->required()->default(now()->toDateString()), DatePicker::make('end')->required()->default(now()->addDays(30)->toDateString())])->action(fn (array $data) => $this->run('preview', $data)), Action::make('generate')->color('primary')->schema([DatePicker::make('start')->required()->default(now()->toDateString()), DatePicker::make('end')->required()->default(now()->addDays(30)->toDateString())])->action(fn (array $data) => $this->run('generate', $data))]; }
    public function run(string $mode, array $data): void { try { $batch = app(SchedulingService::class)->run(auth()->user()->organization, auth()->user(), $mode, $data['start'], $data['end']); Notification::make()->title($batch->batch_number.' completed')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } }
    public function getBatches() { return ScheduleBatch::where('organization_id', auth()->user()->organization_id)->latest()->limit(20)->get(); }
}
