<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\AuditResource\Pages;
use App\Models\AuditEvent;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class AuditResource extends Resource
{
    protected static ?string $model = AuditEvent::class; protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-shield-check'; protected static string | \UnitEnum | null $navigationGroup = 'Administration'; protected static ?string $pluralModelLabel = 'Audit log';
    public static function canViewAny(): bool { return auth()->user()?->can('view audit') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->where('organization_id', auth()->user()->organization_id); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('created_at')->dateTime(), TextColumn::make('actor.name'), TextColumn::make('event')->searchable(), TextColumn::make('channel'), TextColumn::make('reason')->wrap(), TextColumn::make('correlation_id')->copyable()])->defaultSort('created_at', 'desc'); }
    public static function getPages(): array { return ['index' => Pages\ListAudits::route('/')]; }
}
