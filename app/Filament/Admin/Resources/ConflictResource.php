<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\ConflictResource\Pages;
use App\Models\WorkOrderConflict;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class ConflictResource extends Resource
{
    protected static ?string $model = WorkOrderConflict::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-exclamation-triangle';
    protected static string | \UnitEnum | null $navigationGroup = 'Scheduling';
    protected static ?int $navigationSort = 2;
    protected static ?string $pluralModelLabel = 'Conflict queue';
    public static function canViewAny(): bool { return auth()->user()?->can('view work orders') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('type')->badge(), TextColumn::make('primary.number')->label('Primary'), TextColumn::make('secondary.number')->label('Secondary'), TextColumn::make('status')->badge()->color(fn ($state) => $state === 'open' ? 'warning' : 'success'), TextColumn::make('detected_at')->dateTime()->sortable(), TextColumn::make('resolution')])->recordActions([ViewAction::make()])->defaultSort('detected_at', 'desc'); }
    public static function getPages(): array { return ['index' => Pages\ListConflicts::route('/'), 'view' => Pages\ViewConflict::route('/{record}')]; }
}
