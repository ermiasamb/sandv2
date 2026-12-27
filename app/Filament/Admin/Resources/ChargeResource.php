<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\ChargeResource\Pages;
use App\Models\Charge;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class ChargeResource extends Resource
{
    protected static ?string $model = Charge::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-receipt-percent';
    protected static string | \UnitEnum | null $navigationGroup = 'Quality & billing';
    public static function canViewAny(): bool { return auth()->user()?->can('view invoices') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('workOrder.number'), TextColumn::make('description'), TextColumn::make('quantity'), TextColumn::make('amount'), TextColumn::make('currency'), TextColumn::make('status')->badge()])->defaultSort('created_at', 'desc'); }
    public static function getPages(): array { return ['index' => Pages\ListCharges::route('/')]; }
}
