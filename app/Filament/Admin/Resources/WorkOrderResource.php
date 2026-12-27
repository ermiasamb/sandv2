<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\WorkOrderResource\Pages;
use App\Models\WorkOrder;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class WorkOrderResource extends Resource
{
    protected static ?string $model = WorkOrder::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static string | \UnitEnum | null $navigationGroup = 'Service operations';
    protected static ?int $navigationSort = 3;
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('create work orders') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([Select::make('site_id')->relationship('site', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable()->required()->live(), Select::make('service_type_id')->relationship('serviceType', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable()->required()->live(), Select::make('asset_ids')->label('Assets')->relationship('assets', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->multiple()->searchable()->live(), Select::make('priority')->options(['emergency' => 'Emergency', 'high' => 'High', 'normal' => 'Normal', 'low' => 'Low'])->default('normal')->required(), DatePicker::make('due_date')->required()->live(), Textarea::make('description')->columnSpanFull(), Textarea::make('internal_notes')->label('Internal notes')->columnSpanFull()])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('number')->searchable()->sortable()->weight('bold'), TextColumn::make('site.name')->label('Outlet'), TextColumn::make('serviceType.name')->label('Service'), TextColumn::make('origin')->badge(), TextColumn::make('priority')->badge(), TextColumn::make('status')->badge()->color(fn ($state) => match ($state) { 'cancelled' => 'danger', 'completed', 'verified', 'billed' => 'success', 'on_hold' => 'warning', default => 'gray' }), \Filament\Tables\Columns\IconColumn::make('dispatch_hold')->boolean()->label('Held'), TextColumn::make('due_date')->date()->sortable()])->filters([SelectFilter::make('status')->options(array_combine(['new', 'scheduled', 'assigned', 'in_progress', 'on_hold', 'completed', 'verified', 'billed', 'cancelled'], ['New', 'Scheduled', 'Assigned', 'In progress', 'On hold', 'Completed', 'Verified', 'Billed', 'Cancelled']))])->recordActions([ViewAction::make()])->defaultSort('due_date', 'desc'); }
    public static function infolist(Schema $schema): Schema { return $schema->components([\Filament\Infolists\Components\TextEntry::make('number'), \Filament\Infolists\Components\TextEntry::make('site.name'), \Filament\Infolists\Components\TextEntry::make('serviceType.name'), \Filament\Infolists\Components\TextEntry::make('origin'), \Filament\Infolists\Components\TextEntry::make('priority'), \Filament\Infolists\Components\TextEntry::make('status'), \Filament\Infolists\Components\TextEntry::make('due_date')->date(), \Filament\Infolists\Components\TextEntry::make('description')->columnSpanFull(), \Filament\Infolists\Components\TextEntry::make('internal_notes')->columnSpanFull()])->columns(2); }
    public static function getRelations(): array { return [\App\Filament\Admin\Resources\WorkOrderResource\RelationManagers\HistoriesRelationManager::class, \App\Filament\Admin\Resources\WorkOrderResource\RelationManagers\AssignmentsRelationManager::class, \App\Filament\Admin\Resources\WorkOrderResource\RelationManagers\ReasonsRelationManager::class, \App\Filament\Admin\Resources\WorkOrderResource\RelationManagers\VisitsRelationManager::class, \App\Filament\Admin\Resources\WorkOrderResource\RelationManagers\ChecklistRelationManager::class, \App\Filament\Admin\Resources\WorkOrderResource\RelationManagers\AttachmentsRelationManager::class, \App\Filament\Admin\Resources\WorkOrderResource\RelationManagers\ChargesRelationManager::class]; }
    public static function getPages(): array { return ['index' => Pages\ListWorkOrders::route('/'), 'create' => Pages\CreateWorkOrder::route('/create'), 'view' => Pages\ViewWorkOrder::route('/{record}')]; }
}
