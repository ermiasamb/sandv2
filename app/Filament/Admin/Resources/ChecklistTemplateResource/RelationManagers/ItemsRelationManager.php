<?php
namespace App\Filament\Admin\Resources\ChecklistTemplateResource\RelationManagers;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';
    public function form(Schema $schema): Schema { return $schema->components([TextInput::make('label')->required(), Select::make('input_type')->options(['boolean' => 'Yes / No', 'text' => 'Text', 'number' => 'Number', 'photo' => 'Photo'])->required(), Toggle::make('required'), TextInput::make('sort_order')->numeric()->default(0)]); }
    public function table(Table $table): Table { return $table->columns([TextColumn::make('sort_order'), TextColumn::make('label'), TextColumn::make('input_type'), \Filament\Tables\Columns\IconColumn::make('required')->boolean()])->headerActions([CreateAction::make()->visible(fn () => ! $this->getOwnerRecord()->locked_at)])->recordActions([EditAction::make()->visible(fn () => ! $this->getOwnerRecord()->locked_at)]); }
}
