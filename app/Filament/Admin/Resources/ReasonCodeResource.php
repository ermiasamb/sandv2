<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\ReasonCodeResource\Pages;
use App\Models\ReasonCode;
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
class ReasonCodeResource extends Resource
{
    protected static ?string $model = ReasonCode::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-tag';
    protected static string | \UnitEnum | null $navigationGroup = 'Service setup';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage settings') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([Select::make('type')->options(['request' => 'Request', 'failure' => 'Failure', 'cancellation' => 'Cancellation', 'hold' => 'Hold'])->required(), TextInput::make('label')->required(), Select::make('service_type_id')->relationship('serviceType', 'name', fn (Builder $query) => $query->visibleTo(auth()->user())), Toggle::make('is_active')->default(true)])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('type')->badge(), TextColumn::make('label')->searchable(), TextColumn::make('serviceType.name'), IconColumn::make('is_active')->boolean()])->recordActions([EditAction::make()]); }
    public static function getPages(): array { return ['index' => Pages\ListReasonCodes::route('/'), 'create' => Pages\CreateReasonCode::route('/create'), 'edit' => Pages\EditReasonCode::route('/{record}/edit')]; }
}
