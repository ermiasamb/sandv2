<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\ServicePlanResource\Pages;
use App\Models\ServicePlan;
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
class ServicePlanResource extends Resource
{
    protected static ?string $model = ServicePlan::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-calendar-days';
    protected static string | \UnitEnum | null $navigationGroup = 'Scheduling';
    protected static ?int $navigationSort = 1;
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('dispatch work orders') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([TextInput::make('name')->required(), Select::make('client_id')->relationship('client', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->required()->searchable(), Select::make('site_id')->relationship('site', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable(), Select::make('asset_id')->relationship('asset', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable(), Select::make('service_type_id')->relationship('serviceType', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->required(), TextInput::make('interval_count')->numeric()->default(18)->minValue(1)->required(), Select::make('interval_unit')->options(['days' => 'Days', 'weeks' => 'Weeks', 'months' => 'Months'])->default('days')->required(), DatePicker::make('next_due_date')->required(), TextInput::make('generation_lead_days')->numeric()->minValue(0), TextInput::make('matching_window_days')->numeric()->minValue(0), Toggle::make('is_active')->default(true)])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->searchable(), TextColumn::make('client.name'), TextColumn::make('site.name'), TextColumn::make('serviceType.name'), TextColumn::make('next_due_date')->date()->sortable(), \Filament\Tables\Columns\IconColumn::make('is_active')->boolean()])->recordActions([EditAction::make()]); }
    public static function getPages(): array { return ['index' => Pages\ListServicePlans::route('/'), 'create' => Pages\CreateServicePlan::route('/create'), 'edit' => Pages\EditServicePlan::route('/{record}/edit')]; }
}
