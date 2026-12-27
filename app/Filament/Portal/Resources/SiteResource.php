<?php
namespace App\Filament\Portal\Resources;
use App\Filament\Portal\Resources\SiteResource\Pages;
use App\Models\Site;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class SiteResource extends Resource
{
    protected static ?string $model = Site::class; protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-map-pin'; protected static ?int $navigationSort = 2; protected static ?string $modelLabel = 'outlet'; protected static ?string $pluralModelLabel = 'Outlets / sites';
    public static function canViewAny(): bool { return auth()->user()?->hasClientAccess() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->searchable()->sortable()->weight('bold'), TextColumn::make('area.name')->label('Area'), TextColumn::make('city'), TextColumn::make('type')->badge(), TextColumn::make('status')->badge()->color('success')])->recordActions([ViewAction::make()])->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->striped()->stackedOnMobile(); }
    public static function infolist(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema { return $schema->components([\Filament\Infolists\Components\TextEntry::make('name'), \Filament\Infolists\Components\TextEntry::make('area.name'), \Filament\Infolists\Components\TextEntry::make('city'), \Filament\Infolists\Components\TextEntry::make('address'), \Filament\Infolists\Components\TextEntry::make('type'), \Filament\Infolists\Components\TextEntry::make('status')])->columns(2); }
    public static function getPages(): array { return ['index' => Pages\ListSites::route('/'), 'view' => Pages\ViewSite::route('/{record}')]; }
}
