<?php
namespace App\Filament\Admin\Pages;
use App\Domain\DomainException;
use App\Domain\Legacy\LegacyImportService;
use App\Models\LegacyImport as ImportModel;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
class LegacyImport extends Page implements HasActions
{
    use InteractsWithActions;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-arrow-up-tray';
    protected static string | \UnitEnum | null $navigationGroup = 'Administration';
    protected string $view = 'filament.admin.pages.legacy-import';
    public static function canAccess(): bool { return auth()->user()?->can('manage settings') ?? false; }
    protected function getHeaderActions(): array { return [Action::make('import')->schema([FileUpload::make('file')->required()->storeFiles(false), Toggle::make('dry_run')->default(true)])->action(function (array $data): void { try { $file = $data['file']; $file = is_array($file) ? reset($file) : $file; if ($file instanceof TemporaryUploadedFile) $file = new UploadedFile($file->getRealPath(), $file->getClientOriginalName(), $file->getMimeType(), null, true); if (! $file instanceof UploadedFile) throw new DomainException('Choose a CSV or JSON file.'); $import = app(LegacyImportService::class)->import(auth()->user(), $file, (bool) ($data['dry_run'] ?? true)); Notification::make()->title('Processed '.$import->processed.' rows')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } })]; }
    public function getImports() { return ImportModel::visibleTo(auth()->user())->latest()->limit(20)->get(); }
}
