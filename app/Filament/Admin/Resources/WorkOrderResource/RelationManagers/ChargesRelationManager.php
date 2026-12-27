<?php
namespace App\Filament\Admin\Resources\WorkOrderResource\RelationManagers;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class ChargesRelationManager extends RelationManager
{
    protected static string $relationship = 'charges';
    public function table(Table $table): Table { return $table->columns([TextColumn::make('description'), TextColumn::make('quantity'), TextColumn::make('unit_price'), TextColumn::make('tax'), TextColumn::make('amount'), TextColumn::make('currency'), TextColumn::make('status')->badge()]); }
}
