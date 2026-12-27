<?php
namespace App\Filament\Portal\Resources;
use App\Filament\Portal\Resources\AssetResource\Pages;
use App\Models\Asset;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class AssetResource extends Resource
{
    protected static ?string $model = Asset::class; protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack'; protected static ?int $navigationSort = 3; protected static ?string $modelLabel = 'asset'; protected static ?string $pluralModelLabel = 'Assets';
    public static function canViewAny(): bool { return auth()->user()?->hasClientAccess() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('asset_number')->label('Asset no.')->searchable()->sortable()->weight('bold'), TextColumn::make('name')->label('Equipment')->searchable(), TextColumn::make('category.name')->label('Category'), TextColumn::make('site.name')->label('Outlet'), TextColumn::make('status')->badge()->color('success')])->recordActions([ViewAction::make()])->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->striped()->stackedOnMobile(); }
    public static function infolist(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema { return $schema->components([\Filament\Infolists\Components\TextEntry::make('asset_number'), \Filament\Infolists\Components\TextEntry::make('name'), \Filament\Infolists\Components\TextEntry::make('category.name'), \Filament\Infolists\Components\TextEntry::make('site.name'), \Filament\Infolists\Components\TextEntry::make('status')])->columns(2); }
    public static function getPages(): array { return ['index' => Pages\ListAssets::route('/'), 'view' => Pages\ViewAsset::route('/{record}')]; }
}
