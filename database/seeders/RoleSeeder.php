<?php

namespace Database\Seeders;

use App\Domain\Identity\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Roles::PERMISSIONS as $permission) Permission::findOrCreate($permission, 'web');
        $defaults = [
            Roles::ADMIN => Roles::PERMISSIONS,
            Roles::DISPATCHER => ['view clients', 'view sites', 'view assets', 'view service requests', 'create service requests', 'view work orders', 'create work orders', 'dispatch work orders', 'resolve conflicts'],
            Roles::SUPERVISOR => ['view clients', 'view sites', 'view assets', 'view work orders', 'resolve conflicts', 'verify work orders', 'view audit'],
            Roles::TECHNICIAN => ['view assets', 'view work orders'],
            Roles::FINANCE => ['view clients', 'view sites', 'view work orders', 'view invoices', 'manage billing'],
            Roles::CLIENT_MANAGER => ['view sites', 'view assets', 'view service requests', 'create service requests', 'view work orders', 'view invoices'],
            Roles::OUTLET_USER => ['view sites', 'view assets', 'view service requests', 'create service requests', 'view work orders'],
        ];
        foreach ($defaults as $name => $permissions) {
            $role = Role::where('name', $name)->where('guard_name', 'web')->first();
            if (! $role) { $role = Role::create(['name' => $name, 'guard_name' => 'web']); $role->givePermissionTo($permissions); }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
