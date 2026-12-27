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

class ApiAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([...Roles::STAFF, ...Roles::CLIENT] as $role) Role::findOrCreate($role, 'web');
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->get('/api/v1/me')->assertUnauthorized()->assertJsonPath('message', 'Unauthenticated.');
        $this->getJson('/api/v1/clients')->assertUnauthorized();
    }

    public function test_token_can_be_issued_and_revoked(): void
    {
        $organization = Organization::factory()->create(); $user = User::factory()->for($organization)->create(['email' => 'api@example.test', 'password' => 'password']); $user->assignRole(Roles::ADMIN);
        $response = $this->postJson('/api/v1/auth/token', ['email' => 'api@example.test', 'password' => 'password', 'device_name' => 'test'])->assertCreated();
        $token = $response->json('token'); $this->assertNotEmpty($token);
        $this->assertSame(['read', 'write'], $user->tokens()->sole()->abilities);
        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', 'api@example.test');
        $this->withToken($token)->deleteJson('/api/v1/auth/token')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_users_without_an_active_role_scope_cannot_issue_tokens(): void
    {
        $organization = Organization::factory()->create();
        $noRole = User::factory()->for($organization)->create(['email' => 'norole@example.test', 'password' => 'password']);
        $inactive = User::factory()->for($organization)->inactive()->create(['email' => 'inactive@example.test', 'password' => 'password']); $inactive->assignRole(Roles::ADMIN);
        $this->postJson('/api/v1/auth/token', ['email' => $noRole->email, 'password' => 'password', 'device_name' => 'test'])->assertUnprocessable();
        $this->postJson('/api/v1/auth/token', ['email' => $inactive->email, 'password' => 'password', 'device_name' => 'test'])->assertUnprocessable();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_outlet_user_cannot_read_another_client_or_unassigned_site(): void
    {
        $organization = Organization::factory()->create(); $clientA = Client::factory()->for($organization)->create(); $clientB = Client::factory()->for($organization)->create();
        $siteA = Site::factory()->for($organization)->for($clientA)->create(); $siteB = Site::factory()->for($organization)->for($clientA)->create(); $other = Site::factory()->for($organization)->for($clientB)->create();
        $user = User::factory()->for($organization)->for($clientA)->create(); $user->assignRole(Roles::OUTLET_USER); $user->sites()->attach($siteA->id, ['responsibility' => 'outlet_contact']);
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/sites')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $siteA->uuid);
        $this->getJson('/api/v1/sites/'.$siteB->uuid)->assertNotFound();
        $this->getJson('/api/v1/sites/'.$other->uuid)->assertNotFound();
        $this->getJson('/api/v1/clients')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $clientA->uuid);
    }

    public function test_asset_api_is_scoped_by_client_and_site(): void
    {
        $organization = Organization::factory()->create(); $client = Client::factory()->for($organization)->create(); $site = Site::factory()->for($organization)->for($client)->create(); $otherSite = Site::factory()->for($organization)->for($client)->create(); $category = AssetCategory::factory()->for($organization)->create();
        $asset = Asset::factory()->for($organization)->for($client)->for($site)->for($category, 'category')->create(); $other = Asset::factory()->for($organization)->for($client)->for($otherSite)->for($category, 'category')->create();
        $user = User::factory()->for($organization)->for($client)->create(); $user->assignRole(Roles::OUTLET_USER); $user->sites()->attach($site->id, ['responsibility' => 'outlet_contact']);
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/assets')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $asset->uuid);
        $this->getJson('/api/v1/assets/'.$other->uuid)->assertNotFound();
    }
}
