<?php
namespace App\Filament\Admin\Resources\ChecklistTemplateResource\Pages;
use App\Domain\Checklists\ChecklistService;
use App\Filament\Admin\Resources\ChecklistTemplateResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
class EditChecklistTemplate extends EditRecord
{
    protected static string $resource = ChecklistTemplateResource::class;
    protected function getHeaderActions(): array { return [Action::make('version')->label('New version')->action(function (): void { $new = app(ChecklistService::class)->newVersion(auth()->user(), $this->getRecord()); Notification::make()->title('Version '.$new->version.' created')->success()->send(); $this->redirect(static::getResource()::getUrl('edit', ['record' => $new])); })]; }
    protected function mutateFormDataBeforeSave(array $data): array { if ($this->getRecord()->locked_at) abort(409, 'Locked templates must be versioned.'); return $data; }
}
