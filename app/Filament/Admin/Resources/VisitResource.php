<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\VisitResource\Pages;
use App\Models\Visit;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class VisitResource extends Resource
{
    protected static ?string $model = Visit::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-map-pin';
    protected static string | \UnitEnum | null $navigationGroup = 'Service operations';
    protected static ?int $navigationSort = 4;
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('workOrder.number')->label('Work order'), TextColumn::make('technicians.name')->badge(), TextColumn::make('checked_in_at')->dateTime(), TextColumn::make('checked_out_at')->dateTime(), TextColumn::make('outcome')])->recordActions([ViewAction::make()])->defaultSort('created_at', 'desc'); }
    public static function infolist(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema { return $schema->components([\Filament\Infolists\Components\TextEntry::make('workOrder.number'), \Filament\Infolists\Components\TextEntry::make('checked_in_at')->dateTime(), \Filament\Infolists\Components\TextEntry::make('checked_out_at')->dateTime(), \Filament\Infolists\Components\TextEntry::make('outcome'), \Filament\Infolists\Components\TextEntry::make('signer_name'), \Filament\Infolists\Components\TextEntry::make('notes')->columnSpanFull()])->columns(2); }
    public static function getPages(): array { return ['index' => Pages\ListVisits::route('/'), 'view' => Pages\ViewVisit::route('/{record}')]; }
}
