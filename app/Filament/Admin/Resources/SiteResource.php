<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\SiteResource\Pages;
use App\Models\Site;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class SiteResource extends Resource
{
    protected static ?string $model = Site::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-map-pin';
    protected static string | \UnitEnum | null $navigationGroup = 'Clients';
    protected static ?int $navigationSort = 2;
    protected static ?string $modelLabel = 'outlet';
    protected static ?string $pluralModelLabel = 'Outlets / sites';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage sites') ?? false; }
    public static function canEdit($record): bool { return auth()->user()?->can('update', $record) ?? false; }
    public static function canDelete($record): bool { return false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([Select::make('client_id')->relationship('client', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->required()->searchable(), Select::make('area_id')->relationship('area', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable(), TextInput::make('name')->required()->maxLength(255), Select::make('type')->options(['outlet' => 'Outlet', 'warehouse' => 'Warehouse', 'branch' => 'Branch'])->default('outlet')->required(), TextInput::make('city'), TextInput::make('address'), TextInput::make('contact_name'), TextInput::make('contact_phone'), Select::make('status')->options(['active' => 'Active', 'inactive' => 'Inactive'])->default('active')->required()])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->searchable()->sortable()->weight('bold'), TextColumn::make('client.name')->label('Client')->searchable(), TextColumn::make('area.name')->label('Area'), TextColumn::make('city'), TextColumn::make('type')->badge(), TextColumn::make('status')->badge()->color('success')])->recordActions([\Filament\Actions\ViewAction::make(), EditAction::make()])->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->striped()->stackedOnMobile(); }
    public static function infolist(Schema $schema): Schema { return $schema->components([\Filament\Infolists\Components\TextEntry::make('name'), \Filament\Infolists\Components\TextEntry::make('client.name'), \Filament\Infolists\Components\TextEntry::make('area.name'), \Filament\Infolists\Components\TextEntry::make('type'), \Filament\Infolists\Components\TextEntry::make('status'), \Filament\Infolists\Components\TextEntry::make('city'), \Filament\Infolists\Components\TextEntry::make('address'), \Filament\Infolists\Components\TextEntry::make('contact_name'), \Filament\Infolists\Components\TextEntry::make('contact_phone')])->columns(2); }
    public static function getPages(): array { return ['index' => Pages\ListSites::route('/'), 'create' => Pages\CreateSite::route('/create'), 'view' => Pages\ViewSite::route('/{record}'), 'edit' => Pages\EditSite::route('/{record}/edit')]; }
}
