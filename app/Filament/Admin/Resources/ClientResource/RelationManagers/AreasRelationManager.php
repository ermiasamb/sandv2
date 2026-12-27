<?php
namespace App\Filament\Admin\Resources\ClientResource\RelationManagers;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class AreasRelationManager extends RelationManager { protected static string $relationship = 'areas'; protected static ?string $title = 'Area hierarchy'; public function table(Table $table): Table { return $table->columns([TextColumn::make('name')->searchable(), TextColumn::make('parent.name'), TextColumn::make('level')])->defaultSort('level'); } }
