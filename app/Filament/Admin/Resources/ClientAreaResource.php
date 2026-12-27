<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ClientAreaResource\Pages;
use App\Models\ClientArea;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientAreaResource extends Resource
{
    protected static ?string $model = ClientArea::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-map';
    protected static string | \UnitEnum | null $navigationGroup = 'Clients';
    protected static ?int $navigationSort = 3;
    protected static ?string $pluralModelLabel = 'Client areas';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage clients') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema
    {
        return $schema->components([Select::make('client_id')->relationship('client', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->required()->searchable(), Select::make('parent_id')->label('Parent area')->relationship('parent', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable(), TextInput::make('name')->required(), TextInput::make('level')->numeric()->default(1)->required(), TextInput::make('external_code')])->columns(2);
    }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('client.name')->label('Client'), TextColumn::make('name')->searchable()->sortable(), TextColumn::make('parent.name')->label('Parent'), TextColumn::make('level')])->recordActions([EditAction::make()]); }
    public static function getPages(): array { return ['index' => Pages\ListClientAreas::route('/'), 'create' => Pages\CreateClientArea::route('/create'), 'edit' => Pages\EditClientArea::route('/{record}/edit')]; }
}
