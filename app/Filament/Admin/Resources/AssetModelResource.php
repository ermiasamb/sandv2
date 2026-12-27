<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AssetModelResource\Pages;
use App\Models\AssetModel;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AssetModelResource extends Resource
{
    protected static ?string $model = AssetModel::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cube';
    protected static string | \UnitEnum | null $navigationGroup = 'Assets';
    protected static ?int $navigationSort = 3;
    protected static ?string $pluralModelLabel = 'Equipment models';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage assets') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([Select::make('category_id')->relationship('category', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->required()->searchable(), TextInput::make('brand')->required(), TextInput::make('name')->required()]); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('category.name')->label('Category'), TextColumn::make('brand')->searchable()->sortable(), TextColumn::make('name')->searchable()->sortable()])->recordActions([EditAction::make()]); }
    public static function getPages(): array { return ['index' => Pages\ListAssetModels::route('/'), 'create' => Pages\CreateAssetModel::route('/create'), 'edit' => Pages\EditAssetModel::route('/{record}/edit')]; }
}
