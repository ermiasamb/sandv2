<?php
namespace App\Filament\Admin\Resources\ClientResource\RelationManagers;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class SitesRelationManager extends RelationManager { protected static string $relationship = 'sites'; protected static ?string $title = 'Outlets'; public function table(Table $table): Table { return $table->columns([TextColumn::make('name')->searchable(), TextColumn::make('area.name'), TextColumn::make('city'), TextColumn::make('status')->badge()]); } }
