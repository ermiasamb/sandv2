<?php
namespace App\Filament\Admin\Resources\WorkOrderResource\RelationManagers;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class HistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'histories';
    protected static ?string $title = 'Status history';
    public function table(Table $table): Table { return $table->columns([TextColumn::make('changed_at')->dateTime(), TextColumn::make('from_status'), TextColumn::make('to_status')->badge(), TextColumn::make('actor.name'), TextColumn::make('source'), TextColumn::make('reason')->wrap()])->defaultSort('changed_at', 'desc'); }
}
