<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\ChecklistTemplateResource\Pages;
use App\Models\ChecklistTemplate;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class ChecklistTemplateResource extends Resource
{
    protected static ?string $model = ChecklistTemplate::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-list-bullet';
    protected static string | \UnitEnum | null $navigationGroup = 'Quality & billing';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage settings') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([TextInput::make('family_key')->required(), TextInput::make('name')->required(), Select::make('service_type_id')->relationship('serviceType', 'name', fn (Builder $query) => $query->visibleTo(auth()->user())), Select::make('category_id')->relationship('category', 'name', fn (Builder $query) => $query->visibleTo(auth()->user())), Select::make('client_id')->relationship('client', 'name', fn (Builder $query) => $query->visibleTo(auth()->user())), Toggle::make('is_active')->default(true)])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('family_key'), TextColumn::make('name')->searchable(), TextColumn::make('version'), \Filament\Tables\Columns\IconColumn::make('is_active')->boolean(), TextColumn::make('locked_at')->dateTime()])->recordActions([EditAction::make()]); }
    public static function getRelations(): array { return [\App\Filament\Admin\Resources\ChecklistTemplateResource\RelationManagers\ItemsRelationManager::class]; }
    public static function getPages(): array { return ['index' => Pages\ListChecklistTemplates::route('/'), 'create' => Pages\CreateChecklistTemplate::route('/create'), 'edit' => Pages\EditChecklistTemplate::route('/{record}/edit')]; }
}
