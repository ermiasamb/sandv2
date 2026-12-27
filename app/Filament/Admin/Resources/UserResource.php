<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Identity\Roles;
use App\Filament\Admin\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-users';
    protected static string | \UnitEnum | null $navigationGroup = 'Administration';
    protected static ?int $navigationSort = 1;
    protected static ?string $pluralModelLabel = 'Staff & client assignments';
    public static function canViewAny(): bool { return auth()->user()?->can('manage users') ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('manage users') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->where('organization_id', auth()->user()->organization_id); }
    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->required(), TextInput::make('email')->email()->required(), TextInput::make('phone'), TextInput::make('password')->password()->revealable()->dehydrated(fn ($state) => filled($state))->required(fn ($record) => $record === null), Select::make('role')->options(array_combine([...Roles::STAFF, ...Roles::CLIENT], ['Admin', 'Dispatcher', 'Supervisor', 'Technician', 'Finance', 'Client manager', 'Outlet user']))->required()->live(), Select::make('client_id')->label('Client (client users only)')->relationship('client', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable()->live(), Select::make('sites')->relationship('sites', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->multiple()->searchable(), Toggle::make('is_active')->default(true)])->columns(2);
    }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('email')->searchable(), TextColumn::make('roles.name')->badge()->label('Roles'), TextColumn::make('client.name')->label('Client'), TextColumn::make('sites.name')->badge()->label('Outlets'), \Filament\Tables\Columns\IconColumn::make('is_active')->boolean()])->recordActions([EditAction::make()]); }
    public static function getPages(): array { return ['index' => Pages\ListUsers::route('/'), 'create' => Pages\CreateUser::route('/create'), 'edit' => Pages\EditUser::route('/{record}/edit')]; }
}
