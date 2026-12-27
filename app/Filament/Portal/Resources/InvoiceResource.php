<?php
namespace App\Filament\Portal\Resources;
use App\Domain\Identity\Roles;
use App\Filament\Portal\Resources\InvoiceResource\Pages;
use App\Models\Invoice;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-banknotes';
    public static function canViewAny(): bool { return auth()->user()?->hasRole(Roles::CLIENT_MANAGER) ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('number'), TextColumn::make('total')->money(fn ($record) => $record->currency), TextColumn::make('status')->badge(), TextColumn::make('issued_at')->dateTime()])->recordActions([ViewAction::make()])->defaultSort('created_at', 'desc'); }
    public static function infolist(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema { return $schema->components([\Filament\Infolists\Components\TextEntry::make('number'), \Filament\Infolists\Components\TextEntry::make('status'), \Filament\Infolists\Components\TextEntry::make('subtotal'), \Filament\Infolists\Components\TextEntry::make('tax'), \Filament\Infolists\Components\TextEntry::make('total'), \Filament\Infolists\Components\TextEntry::make('currency')])->columns(2); }
    public static function getPages(): array { return ['index' => Pages\ListInvoices::route('/'), 'view' => Pages\ViewInvoice::route('/{record}')]; }
}
