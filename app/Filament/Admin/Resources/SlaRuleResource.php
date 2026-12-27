<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\SlaRuleResource\Pages;
use App\Models\SlaRule;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class SlaRuleResource extends Resource
{
    protected static ?string $model = SlaRule::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clock';
    protected static string | \UnitEnum | null $navigationGroup = 'Service setup';
    protected static ?string $pluralModelLabel = 'SLA rules';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage settings') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([Select::make('client_id')->relationship('client', 'name', fn (Builder $query) => $query->visibleTo(auth()->user())), Select::make('service_type_id')->relationship('serviceType', 'name', fn (Builder $query) => $query->visibleTo(auth()->user())), Select::make('priority')->options(['emergency' => 'Emergency', 'high' => 'High', 'normal' => 'Normal', 'low' => 'Low'])->required(), TextInput::make('response_minutes')->numeric()->minValue(0)->required(), TextInput::make('resolution_minutes')->numeric()->minValue(0)->required(), Toggle::make('is_active')->default(true)])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('client.name'), TextColumn::make('serviceType.name'), TextColumn::make('priority')->badge(), TextColumn::make('response_minutes'), TextColumn::make('resolution_minutes'), IconColumn::make('is_active')->boolean()])->recordActions([EditAction::make()]); }
    public static function getPages(): array { return ['index' => Pages\ListSlaRules::route('/'), 'create' => Pages\CreateSlaRule::route('/create'), 'edit' => Pages\EditSlaRule::route('/{record}/edit')]; }
}
