<?php
namespace App\Filament\Portal\Resources;
use App\Filament\Portal\Resources\WorkOrderResource\Pages;
use App\Models\WorkOrder;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class WorkOrderResource extends Resource
{
    protected static ?string $model = WorkOrder::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $pluralModelLabel = 'Work order tracking';
    public static function canViewAny(): bool { return auth()->user()?->hasClientAccess() ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('number')->searchable(), TextColumn::make('site.name'), TextColumn::make('serviceType.name'), TextColumn::make('status')->badge(), TextColumn::make('due_date')->date()])->recordActions([ViewAction::make()])->defaultSort('due_date', 'desc'); }
    public static function infolist(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema { return $schema->components([\Filament\Infolists\Components\TextEntry::make('number'), \Filament\Infolists\Components\TextEntry::make('site.name'), \Filament\Infolists\Components\TextEntry::make('serviceType.name'), \Filament\Infolists\Components\TextEntry::make('status'), \Filament\Infolists\Components\TextEntry::make('due_date')->date(), \Filament\Infolists\Components\TextEntry::make('description')->columnSpanFull()])->columns(2); }
    public static function getRelations(): array { return [\App\Filament\Portal\Resources\WorkOrderResource\RelationManagers\HistoriesRelationManager::class]; }
    public static function getPages(): array { return ['index' => Pages\ListWorkOrders::route('/'), 'view' => Pages\ViewWorkOrder::route('/{record}')]; }
}
