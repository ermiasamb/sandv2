<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\PriceRuleResource\Pages;
use App\Models\PriceRule;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class PriceRuleResource extends Resource
{
    protected static ?string $model = PriceRule::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-currency-dollar';
    protected static string | \UnitEnum | null $navigationGroup = 'Quality & billing';
    public static function canViewAny(): bool { return auth()->user()?->can('manage billing') ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage billing') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([Select::make('client_id')->relationship('client', 'name', fn (Builder $query) => $query->visibleTo(auth()->user())), Select::make('service_type_id')->relationship('serviceType', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->required(), Select::make('category_id')->relationship('category', 'name', fn (Builder $query) => $query->visibleTo(auth()->user())), Select::make('basis')->options(['per_work_order' => 'Per work order', 'per_asset' => 'Per asset', 'per_visit' => 'Per visit'])->required(), TextInput::make('price')->numeric()->minValue(0)->required(), TextInput::make('tax_rate')->numeric()->minValue(0)->maxValue(100)->default(0), TextInput::make('currency')->default('ETB')->maxLength(3)->required(), DatePicker::make('valid_from')->required(), DatePicker::make('valid_to'), Toggle::make('is_active')->default(true)])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('client.name'), TextColumn::make('serviceType.name'), TextColumn::make('basis'), TextColumn::make('price'), TextColumn::make('currency'), TextColumn::make('valid_from')->date(), \Filament\Tables\Columns\IconColumn::make('is_active')->boolean()])->recordActions([EditAction::make()]); }
    public static function getPages(): array { return ['index' => Pages\ListPriceRules::route('/'), 'create' => Pages\CreatePriceRule::route('/create'), 'edit' => Pages\EditPriceRule::route('/{record}/edit')]; }
}
