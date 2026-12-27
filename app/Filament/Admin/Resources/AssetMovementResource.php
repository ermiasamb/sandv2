<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\AssetMovementResource\Pages;
use App\Models\AssetMovement;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class AssetMovementResource extends Resource
{
    protected static ?string $model = AssetMovement::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-arrows-right-left';
    protected static string | \UnitEnum | null $navigationGroup = 'Assets';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user())->with(['asset', 'fromSite', 'toSite', 'actor']); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('moved_at')->dateTime()->sortable(), TextColumn::make('asset.asset_number')->searchable(), TextColumn::make('fromSite.name'), TextColumn::make('toSite.name'), TextColumn::make('actor.name'), TextColumn::make('reason')->wrap()])->recordActions([Action::make('asset')->url(fn ($record) => AssetResource::getUrl('view', ['record' => $record->asset]))])->defaultSort('moved_at', 'desc'); }
    public static function getPages(): array { return ['index' => Pages\ListAssetMovements::route('/')]; }
}
