<?php

namespace Tests\Feature;

use App\Domain\Identity\Roles;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Client;
use App\Models\Organization;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ScopePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_manager_only_sees_own_client_and_outlet_user_only_assigned_sites(): void
    {
        foreach ([...Roles::STAFF, ...Roles::CLIENT] as $role) Role::findOrCreate($role, 'web');
        $organization = Organization::factory()->create(); $clientA = Client::factory()->for($organization)->create(); $clientB = Client::factory()->for($organization)->create();
        $siteA = Site::factory()->for($organization)->for($clientA)->create(); $siteB = Site::factory()->for($organization)->for($clientA)->create(); $other = Site::factory()->for($organization)->for($clientB)->create();
        $manager = User::factory()->for($organization)->for($clientA)->create(); $manager->assignRole(Roles::CLIENT_MANAGER);
        $outlet = User::factory()->for($organization)->for($clientA)->create(); $outlet->assignRole(Roles::OUTLET_USER); $outlet->sites()->attach($siteA->id, ['responsibility' => 'outlet_contact']);
        $this->assertTrue($manager->can('view', $siteA)); $this->assertTrue($manager->can('view', $siteB)); $this->assertFalse($manager->can('view', $other));
        $this->assertTrue($outlet->can('view', $siteA)); $this->assertFalse($outlet->can('view', $siteB)); $this->assertFalse($outlet->can('view', $other));
        $this->assertFalse($manager->can('view', $clientB)); $this->assertTrue($manager->can('view', $clientA));
    }

    public function test_asset_policy_does_not_leak_cross_client_or_cross_site(): void
    {
        Role::findOrCreate(Roles::OUTLET_USER, 'web');
        $organization = Organization::factory()->create(); $clientA = Client::factory()->for($organization)->create(); $clientB = Client::factory()->for($organization)->create();
        $siteA = Site::factory()->for($organization)->for($clientA)->create(); $siteB = Site::factory()->for($organization)->for($clientA)->create(); $other = Site::factory()->for($organization)->for($clientB)->create(); $category = AssetCategory::factory()->for($organization)->create();
        $assetA = Asset::factory()->for($organization)->for($clientA)->for($siteA)->for($category, 'category')->create(); $assetB = Asset::factory()->for($organization)->for($clientA)->for($siteB)->for($category, 'category')->create(); $assetOther = Asset::factory()->for($organization)->for($clientB)->for($other)->for($category, 'category')->create();
        $user = User::factory()->for($organization)->for($clientA)->create(); $user->assignRole(Roles::OUTLET_USER); $user->sites()->attach($siteA->id, ['responsibility' => 'outlet_contact']);
        $this->assertTrue($user->can('view', $assetA)); $this->assertFalse($user->can('view', $assetB)); $this->assertFalse($user->can('view', $assetOther));
    }

    public function test_users_without_valid_scope_cannot_read_other_organizations(): void
    {
        Role::findOrCreate(Roles::ADMIN, 'web'); Role::findOrCreate(Roles::CLIENT_MANAGER, 'web');
        $organizationA = Organization::factory()->create(); $organizationB = Organization::factory()->create();
        $clientA = Client::factory()->for($organizationA)->create(); $clientB = Client::factory()->for($organizationB)->create();
        $staff = User::factory()->for($organizationA)->create(); $staff->assignRole(Roles::ADMIN);
        $mixed = User::factory()->for($organizationA)->for($clientA)->create(); $mixed->assignRole([Roles::ADMIN, Roles::CLIENT_MANAGER]);
        $this->assertFalse($staff->can('view', $clientB));
        $this->assertFalse($mixed->can('view', $clientA));
        $this->assertSame(0, Client::query()->visibleTo($mixed)->count());
    }
}
