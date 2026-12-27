<?php
namespace App\Filament\Portal\Resources\WorkOrderResource\RelationManagers;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class HistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'histories';
    protected static ?string $title = 'Progress timeline';
    public function table(Table $table): Table { return $table->columns([TextColumn::make('changed_at')->dateTime(), TextColumn::make('to_status')->badge()])->defaultSort('changed_at', 'desc'); }
}
