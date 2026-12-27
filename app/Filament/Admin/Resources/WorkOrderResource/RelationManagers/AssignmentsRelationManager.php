<?php
namespace App\Filament\Admin\Resources\WorkOrderResource\RelationManagers;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class AssignmentsRelationManager extends RelationManager { protected static string $relationship = 'assignments'; public function table(Table $table): Table { return $table->columns([TextColumn::make('technician.name'), TextColumn::make('starts_at')->dateTime(), TextColumn::make('ends_at')->dateTime(), TextColumn::make('status')->badge(), TextColumn::make('assigner.name')])->defaultSort('assigned_at', 'desc'); } }
