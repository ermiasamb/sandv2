<?php

namespace App\Filament\Admin\Resources\AssetResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';
    protected static ?string $title = 'Movement timeline';
    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('moved_at')->dateTime()->sortable(), TextColumn::make('fromSite.name')->label('From'), TextColumn::make('toSite.name')->label('To'), TextColumn::make('actor.name')->label('Moved by'), TextColumn::make('reason')->wrap(), TextColumn::make('workOrder.number')->label('Work order')])->defaultSort('moved_at', 'desc');
    }
}
