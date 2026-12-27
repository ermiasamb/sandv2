<?php
namespace App\Domain\Identity;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
final class RoleService
{
    public function __construct(private RecordAudit $audit) {}
    public function sync(User $actor, string $name, array $permissions): Role
    {
        ScopeGuard::staff($actor, 'manage users');
        if ($name === Roles::ADMIN || ! in_array($name, [...Roles::STAFF, ...Roles::CLIENT], true)) throw new DomainException('The administrator role is fixed; select another supported role.', 422);
        if (array_diff($permissions, Roles::PERMISSIONS)) throw new DomainException('Unsupported permission.', 422);
        $role = Role::findByName($name, 'web'); $before = $role->permissions()->pluck('name')->all(); $role->syncPermissions($permissions); app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->audit->handle($actor, 'role.permissions_updated', 'admin_panel', null, ['role' => $name, 'permissions' => $before], ['role' => $name, 'permissions' => $permissions]);
        return $role;
    }
}
