<?php
namespace App\Filament\Admin\Resources;
use App\Domain\Identity\Roles;
use App\Filament\Admin\Resources\TechnicianResource\Pages;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class TechnicianResource extends Resource
{
    protected static ?string $model = User::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-wrench';
    protected static string | \UnitEnum | null $navigationGroup = 'Workforce';
    protected static ?string $pluralModelLabel = 'Technicians';
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->where('organization_id', auth()->user()->organization_id)->whereNull('client_id')->role(Roles::TECHNICIAN); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->searchable(), TextColumn::make('email')->searchable(), TextColumn::make('phone'), IconColumn::make('is_active')->boolean()])->recordActions([Action::make('manage')->url(fn ($record) => UserResource::getUrl('edit', ['record' => $record]))->visible(fn () => auth()->user()->can('manage users'))]); }
    public static function getPages(): array { return ['index' => Pages\ListTechnicians::route('/')]; }
}
