<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\ClientResource\Pages;
use App\Models\Client;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class ClientResource extends Resource
{
    protected static ?string $model = Client::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';
    protected static string | \UnitEnum | null $navigationGroup = 'Clients';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'client';
    protected static ?string $pluralModelLabel = 'Clients';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage clients') ?? false; }
    public static function canEdit($record): bool { return auth()->user()?->can('update', $record) ?? false; }
    public static function canDelete($record): bool { return false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([TextInput::make('name')->required()->maxLength(255), TextInput::make('industry'), TextInput::make('tin')->label('TIN'), TextInput::make('external_code'), Select::make('status')->options(['active' => 'Active', 'inactive' => 'Inactive'])->default('active')->required()])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->searchable()->sortable()->weight('bold'), TextColumn::make('industry')->searchable(), TextColumn::make('status')->badge()->color('success'), TextColumn::make('sites_count')->counts('sites')->label('Outlets'), TextColumn::make('updated_at')->date()->label('Updated')->sortable()])->recordActions([\Filament\Actions\ViewAction::make(), EditAction::make()])->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->striped()->stackedOnMobile(); }
    public static function infolist(Schema $schema): Schema { return $schema->components([\Filament\Infolists\Components\TextEntry::make('name'), \Filament\Infolists\Components\TextEntry::make('industry'), \Filament\Infolists\Components\TextEntry::make('tin'), \Filament\Infolists\Components\TextEntry::make('external_code'), \Filament\Infolists\Components\TextEntry::make('status')])->columns(2); }
    public static function getRelations(): array { return [ClientResource\RelationManagers\AreasRelationManager::class, ClientResource\RelationManagers\SitesRelationManager::class]; }
    public static function getPages(): array { return ['index' => Pages\ListClients::route('/'), 'create' => Pages\CreateClient::route('/create'), 'view' => Pages\ViewClient::route('/{record}'), 'edit' => Pages\EditClient::route('/{record}/edit')]; }
}
