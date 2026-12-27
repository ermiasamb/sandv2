<?php
namespace App\Filament\Admin\Resources\WorkOrderResource\RelationManagers;
use App\Domain\Checklists\ChecklistService;
use App\Domain\DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class ChecklistRelationManager extends RelationManager
{
    protected static string $relationship = 'workOrderAssets';
    protected static ?string $title = 'Asset checklists';
    public function table(Table $table): Table { return $table->columns([TextColumn::make('asset.asset_number'), TextColumn::make('checklistTemplate.name'), TextColumn::make('checklistTemplate.version'), TextColumn::make('answers_count')->counts('answers')->label('Answers')])->recordActions([Action::make('answer')->visible(fn ($record) => $record->checklist_template_id !== null)->schema([\Filament\Forms\Components\Select::make('item_id')->options(fn ($record) => $record->checklistTemplate?->items()->get()->mapWithKeys(fn ($item) => [$item->id => $item->label])->all() ?? [])->required(), TextInput::make('value')->required()])->action(function ($record, array $data): void { try { $item = $record->checklistTemplate->items()->findOrFail($data['item_id']); $value = match ($item->input_type) { 'boolean' => in_array(strtolower($data['value']), ['1', 'true', 'yes'], true), 'number' => (float) $data['value'], default => $data['value'] }; app(ChecklistService::class)->answer(auth()->user(), $record, (int) $data['item_id'], $value); Notification::make()->title('Answer saved')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } })]); }
}
