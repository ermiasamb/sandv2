<?php
namespace App\Filament\Admin\Pages;
use App\Domain\DomainException;
use App\Domain\Identity\Roles;
use App\Domain\Identity\RoleService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Spatie\Permission\Models\Role;
class RolesPermissions extends Page implements HasActions
{
    use InteractsWithActions;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-shield-check';
    protected static string | \UnitEnum | null $navigationGroup = 'Administration';
    protected static ?string $navigationLabel = 'Roles & permissions';
    protected string $view = 'filament.admin.pages.roles-permissions';
    public static function canAccess(): bool { return auth()->user()?->can('manage users') ?? false; }
    public function getRoles() { return Role::where('guard_name', 'web')->with('permissions')->orderBy('name')->get(); }
    protected function getHeaderActions(): array { return [Action::make('edit')->label('Edit permissions')->schema([Select::make('role')->options(array_combine(array_filter([...Roles::STAFF, ...Roles::CLIENT], fn ($role) => $role !== Roles::ADMIN), array_filter([...Roles::STAFF, ...Roles::CLIENT], fn ($role) => $role !== Roles::ADMIN)))->default(Roles::DISPATCHER)->live()->afterStateUpdated(fn ($state, \Filament\Schemas\Components\Utilities\Set $set) => $set('permissions', Role::where('name', $state)->first()?->permissions()->pluck('name')->all() ?? []))->required(), CheckboxList::make('permissions')->options(array_combine(Roles::PERMISSIONS, Roles::PERMISSIONS))->default(fn () => Role::where('name', Roles::DISPATCHER)->first()?->permissions()->pluck('name')->all() ?? [])->columns(2)])->action(function (array $data): void { try { app(RoleService::class)->sync(auth()->user(), $data['role'], $data['permissions'] ?? []); Notification::make()->title('Role permissions updated')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } })]; }
}
