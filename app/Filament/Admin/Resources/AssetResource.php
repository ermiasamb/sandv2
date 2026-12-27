<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\AssetResource\Pages;
use App\Models\Asset;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class AssetResource extends Resource
{
    protected static ?string $model = Asset::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static string | \UnitEnum | null $navigationGroup = 'Assets';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'asset';
    protected static ?string $pluralModelLabel = 'Asset register';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage assets') ?? false; }
    public static function canEdit($record): bool { return auth()->user()?->can('update', $record) ?? false; }
    public static function canDelete($record): bool { return false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('client_id')->relationship('client', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->required()->searchable()->live(),
            Select::make('site_id')->relationship('site', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable()->live()->disabled(fn ($record) => $record !== null),
            Select::make('category_id')->relationship('category', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->required()->searchable()->live(),
            Select::make('model_id')->relationship('model', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable(),
            TextInput::make('asset_number')->maxLength(100)->helperText('Leave blank to generate automatically.'), TextInput::make('name')->required()->maxLength(255), TextInput::make('serial_number')->maxLength(255), TextInput::make('qr_code')->maxLength(255)->helperText('Leave blank to generate a unique QR identity.'),
            Select::make('ownership')->options(['client' => 'Client', 'organization' => 'Organization', 'third_party' => 'Third party'])->default('client')->required(), Select::make('status')->options(['active' => 'Active', 'inactive' => 'Inactive', 'maintenance' => 'Maintenance'])->default('active')->required(), DatePicker::make('installed_at'), DatePicker::make('warranty_until'), Toggle::make('is_critical'), Toggle::make('amc_active'),
        ])->columns(2);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('asset_number')->label('Asset no.')->searchable()->sortable()->copyable()->weight('bold'), TextColumn::make('name')->label('Equipment')->searchable()->sortable(), TextColumn::make('category.name')->label('Category')->searchable(), TextColumn::make('model.brand')->label('Make')->toggleable(), TextColumn::make('model.name')->label('Model')->toggleable(), TextColumn::make('site.name')->label('Outlet')->searchable(), TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) { 'active' => 'success', 'inactive' => 'gray', 'maintenance' => 'warning', default => 'gray' })->sortable(), TextColumn::make('is_critical')->label('Critical')->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')->sortable()])->filters([SelectFilter::make('status')->options(['active' => 'Active', 'inactive' => 'Inactive', 'maintenance' => 'Maintenance']), SelectFilter::make('category')->relationship('category', 'name')])->recordActions([ViewAction::make()])->defaultSort('asset_number')->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->striped()->stackedOnMobile();
    }
    public static function infolist(Schema $schema): Schema { return $schema->components([\Filament\Infolists\Components\TextEntry::make('asset_number')->copyable(), \Filament\Infolists\Components\TextEntry::make('name'), \Filament\Infolists\Components\TextEntry::make('client.name'), \Filament\Infolists\Components\TextEntry::make('site.name'), \Filament\Infolists\Components\TextEntry::make('category.name'), \Filament\Infolists\Components\TextEntry::make('model.name'), \Filament\Infolists\Components\TextEntry::make('serial_number'), \Filament\Infolists\Components\TextEntry::make('qr_code')->copyable(), \Filament\Infolists\Components\TextEntry::make('ownership'), \Filament\Infolists\Components\TextEntry::make('status'), \Filament\Infolists\Components\TextEntry::make('installed_at')->date(), \Filament\Infolists\Components\TextEntry::make('warranty_until')->date(), \Filament\Infolists\Components\IconEntry::make('is_critical')->boolean(), \Filament\Infolists\Components\IconEntry::make('amc_active')->boolean()])->columns(2); }
    public static function getRelations(): array { return [AssetResource\RelationManagers\MovementsRelationManager::class]; }
    public static function getPages(): array { return ['index' => Pages\ListAssets::route('/'), 'create' => Pages\CreateAsset::route('/create'), 'view' => Pages\ViewAsset::route('/{record}'), 'edit' => Pages\EditAsset::route('/{record}/edit')]; }
}
