<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\AssignmentResource\Pages;
use App\Models\WorkOrderAssignment;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class AssignmentResource extends Resource
{
    protected static ?string $model = WorkOrderAssignment::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-group';
    protected static string | \UnitEnum | null $navigationGroup = 'Workforce';
    protected static ?string $pluralModelLabel = 'Assignments';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user())->with(['workOrder', 'technician']); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('workOrder.number')->searchable(), TextColumn::make('technician.name')->searchable(), TextColumn::make('starts_at')->dateTime(), TextColumn::make('ends_at')->dateTime(), TextColumn::make('status')->badge()])->recordActions([Action::make('work_order')->url(fn ($record) => WorkOrderResource::getUrl('view', ['record' => $record->workOrder]))])->defaultSort('starts_at', 'desc'); }
    public static function getPages(): array { return ['index' => Pages\ListAssignments::route('/')]; }
}
