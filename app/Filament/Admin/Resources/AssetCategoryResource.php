<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AssetCategoryResource\Pages;
use App\Models\AssetCategory;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AssetCategoryResource extends Resource
{
    protected static ?string $model = AssetCategory::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-tag';
    protected static string | \UnitEnum | null $navigationGroup = 'Assets';
    protected static ?int $navigationSort = 2;
    protected static ?string $pluralModelLabel = 'Categories';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage assets') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([TextInput::make('name')->required(), Select::make('status')->options(['active' => 'Active', 'inactive' => 'Inactive'])->default('active')->required()]); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('status')->badge(), TextColumn::make('models_count')->counts('models')->label('Models')])->recordActions([EditAction::make()]); }
    public static function getPages(): array { return ['index' => Pages\ListAssetCategories::route('/'), 'create' => Pages\CreateAssetCategory::route('/create'), 'edit' => Pages\EditAssetCategory::route('/{record}/edit')]; }
}
