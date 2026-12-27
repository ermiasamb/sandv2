<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\ClientUserResource\Pages;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class ClientUserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user';
    protected static string | \UnitEnum | null $navigationGroup = 'Clients';
    protected static ?string $pluralModelLabel = 'Client users';
    public static function canViewAny(): bool { return auth()->user()?->can('manage users') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->where('organization_id', auth()->user()->organization_id)->whereNotNull('client_id')->with(['client', 'sites']); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->searchable(), TextColumn::make('email')->searchable(), TextColumn::make('client.name'), TextColumn::make('sites.name')->badge(), IconColumn::make('is_active')->boolean()])->recordActions([Action::make('manage')->url(fn ($record) => UserResource::getUrl('edit', ['record' => $record]))]); }
    public static function getPages(): array { return ['index' => Pages\ListClientUsers::route('/')]; }
}
