<?php

namespace Tests\Feature;

use App\Domain\Identity\Roles;
use App\Models\Client;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([...Roles::STAFF, ...Roles::CLIENT] as $role) Role::findOrCreate($role, 'web');
    }

    public function test_guests_are_redirected_to_the_correct_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/portal')->assertRedirect('/portal/login');
    }

    public function test_staff_can_access_admin_but_not_portal(): void
    {
        $organization = Organization::factory()->create();
        $staff = User::factory()->for($organization)->create(); $staff->assignRole(Roles::DISPATCHER);
        $this->actingAs($staff)->get('/admin')->assertOk();
        $this->get('/portal')->assertForbidden();
    }

    public function test_client_manager_can_access_portal_but_not_admin(): void
    {
        $organization = Organization::factory()->create(); $client = Client::factory()->for($organization)->create();
        $user = User::factory()->for($organization)->for($client)->create(); $user->assignRole(Roles::CLIENT_MANAGER);
        $this->actingAs($user)->get('/portal')->assertOk();
        $this->get('/admin')->assertForbidden();
    }

    public function test_inactive_users_cannot_access_either_panel(): void
    {
        $organization = Organization::factory()->create(); $client = Client::factory()->for($organization)->create();
        $staff = User::factory()->for($organization)->inactive()->create(); $staff->assignRole(Roles::ADMIN);
        $this->actingAs($staff)->get('/admin')->assertForbidden();
        $clientUser = User::factory()->for($organization)->for($client)->inactive()->create(); $clientUser->assignRole(Roles::CLIENT_MANAGER);
        $this->actingAs($clientUser)->get('/portal')->assertForbidden();
    }

    public static function panelRoles(): iterable
    {
        foreach ([...Roles::STAFF, ...Roles::CLIENT] as $role) {
            yield $role => [$role, in_array($role, Roles::STAFF, true)];
        }
    }

    #[DataProvider('panelRoles')]
    public function test_all_staff_and_client_roles_have_the_correct_panel(string $role, bool $isStaff): void
    {
        $organization = Organization::factory()->create(); $client = Client::factory()->for($organization)->create();
        $user = User::factory()->for($organization)->create(['client_id' => $isStaff ? null : $client->id]);
        $user->assignRole($role);
        $this->actingAs($user);
        $this->get('/admin')->assertStatus($isStaff ? 200 : 403);
        $this->get('/portal')->assertStatus($isStaff ? 403 : 200);
    }

    public function test_staff_only_panel_routes_are_not_available_to_clients(): void
    {
        $organization = Organization::factory()->create(); $client = Client::factory()->for($organization)->create();
        $user = User::factory()->for($organization)->for($client)->create(); $user->assignRole(Roles::CLIENT_MANAGER);
        $this->actingAs($user)->get('/admin/clients')->assertForbidden();
        $this->get('/portal/clients')->assertNotFound();
    }

    public function test_mixed_staff_and_client_roles_are_denied_in_both_panels(): void
    {
        $organization = Organization::factory()->create(); $client = Client::factory()->for($organization)->create();
        $user = User::factory()->for($organization)->for($client)->create(); $user->assignRole([Roles::ADMIN, Roles::CLIENT_MANAGER]);
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->get('/portal')->assertForbidden();
    }

    public function test_user_without_a_role_cannot_access_either_panel(): void
    {
        $organization = Organization::factory()->create(); $user = User::factory()->for($organization)->create();
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->get('/portal')->assertForbidden();
    }

    public function test_staff_without_an_organization_cannot_access_either_panel(): void
    {
        $user = User::factory()->create(['organization_id' => null]); $user->assignRole(Roles::ADMIN);
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->get('/portal')->assertForbidden();
    }
}
