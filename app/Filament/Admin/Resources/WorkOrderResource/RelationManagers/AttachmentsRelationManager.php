<?php
namespace App\Filament\Admin\Resources\WorkOrderResource\RelationManagers;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class AttachmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'attachments';
    public function table(Table $table): Table { return $table->columns([TextColumn::make('kind'), TextColumn::make('original_name')->url(fn ($record) => route('evidence.show', $record->uuid)), TextColumn::make('size'), TextColumn::make('mime')]); }
}
