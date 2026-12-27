<?php
namespace App\Filament\Admin\Resources\WorkOrderResource\RelationManagers;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class VisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'visits';
    protected static ?string $title = 'Visits';
    public function table(Table $table): Table { return $table->columns([TextColumn::make('checked_in_at')->dateTime(), TextColumn::make('checked_out_at')->dateTime(), TextColumn::make('outcome'), TextColumn::make('technicians.name')->badge(), TextColumn::make('signer_name')])->defaultSort('created_at', 'desc'); }
}
