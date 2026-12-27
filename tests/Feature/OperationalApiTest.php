<?php

namespace Tests\Feature;

use App\Domain\Identity\Roles;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\ServicePlan;
use App\Models\ServiceType;
use App\Models\Site;
use App\Models\User;
use App\Models\Visit;
use App\Models\WorkOrder;
use App\Models\WorkOrderConflict;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OperationalApiTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        foreach (Roles::PERMISSIONS as $permission) Permission::findOrCreate($permission, 'web');
        foreach ([Roles::ADMIN => Roles::PERMISSIONS, Roles::DISPATCHER => ['create work orders', 'dispatch work orders', 'resolve conflicts', 'view work orders'], Roles::TECHNICIAN => ['view work orders'], Roles::SUPERVISOR => ['resolve conflicts', 'view work orders'], Roles::CLIENT_MANAGER => ['create service requests', 'view work orders', 'view invoices'], Roles::OUTLET_USER => ['create service requests', 'view work orders']] as $role => $permissions) Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        $org = Organization::factory()->create(); $client = Client::factory()->for($org)->create(); $site = Site::factory()->for($org)->for($client)->create(); $category = AssetCategory::factory()->for($org)->create(); $asset = Asset::factory()->for($org)->for($client)->for($site)->for($category, 'category')->create(); $service = ServiceType::create(['organization_id' => $org->id, 'code' => 'repair', 'name' => 'Repair']);
        $admin = User::factory()->for($org)->create(); $admin->assignRole(Roles::ADMIN); $manager = User::factory()->for($org)->for($client)->create(); $manager->assignRole(Roles::CLIENT_MANAGER);
        return compact('org', 'client', 'site', 'category', 'asset', 'service', 'admin', 'manager');
    }

    private function orderPayload(array $f, array $extra = []): array
    {
        return array_merge(['site_uuid' => $f['site']->uuid, 'service_type_uuid' => $f['service']->uuid, 'asset_uuids' => [$f['asset']->uuid], 'due_date' => now()->toDateString(), 'description' => 'API work order'], $extra);
    }

    public function test_service_type_and_scoped_service_request_resources(): void
    {
        $f = $this->fixture(); Notification::fake(); Sanctum::actingAs($f['manager'], ['read', 'write']);
        $this->getJson('/api/v1/service-types')->assertOk()->assertJsonPath('data.0.uuid', $f['service']->uuid);
        $payload = ['site_uuid' => $f['site']->uuid, 'asset_uuid' => $f['asset']->uuid, 'service_type_uuid' => $f['service']->uuid, 'subject' => 'Temperature', 'description' => 'Not cooling'];
        $request = $this->postJson('/api/v1/service-requests', $payload)->assertCreated()->assertJsonPath('data.service_type_uuid', $f['service']->uuid)->assertJsonPath('data.source_channel', 'api');
        $this->getJson('/api/v1/service-requests/'.$request->json('data.uuid'))->assertOk()->assertJsonPath('data.site_uuid', $f['site']->uuid);
        $other = Client::factory()->for($f['org'])->create(); $outside = Site::factory()->for($f['org'])->for($other)->create();
        $this->postJson('/api/v1/service-requests', array_merge($payload, ['site_uuid' => $outside->uuid]))->assertUnprocessable()->assertJsonValidationErrors('site_id');
    }

    public function test_work_order_create_and_transitions_enforce_scope_and_token_abilities(): void
    {
        $f = $this->fixture(); Sanctum::actingAs($f['manager'], ['read', 'write']); $this->postJson('/api/v1/work-orders', $this->orderPayload($f))->assertForbidden();
        Sanctum::actingAs($f['admin'], ['read']); $this->postJson('/api/v1/work-orders', $this->orderPayload($f))->assertForbidden();
        Sanctum::actingAs($f['admin'], ['read', 'write']); $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($f, ['internal_notes' => 'PRIVATE STAFF']))->assertCreated()->assertJsonPath('data.origin', 'manual')->assertJsonPath('data.source_channel', 'api')->assertJsonPath('data.asset_uuids.0', $f['asset']->uuid)->assertJsonPath('data.work_order_assets.0.asset_uuid', $f['asset']->uuid);
        $uuid = $order->json('data.uuid'); $this->patchJson('/api/v1/work-orders/'.$uuid.'/status', ['status' => 'scheduled', 'expected_status' => 'new'])->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->patchJson('/api/v1/work-orders/'.$uuid.'/status', ['status' => 'assigned', 'expected_status' => 'new'])->assertStatus(409);
        Sanctum::actingAs($f['manager'], ['read']); $this->getJson('/api/v1/work-orders/'.$uuid)->assertOk()->assertJsonMissingPath('data.internal_notes')->assertJsonMissingPath('data.work_order_assets')->assertJsonMissingPath('data.conflict_state');
        $this->patchJson('/api/v1/work-orders/'.$uuid.'/status', ['status' => 'assigned'])->assertForbidden();
        $other = Client::factory()->for($f['org'])->create(); $outsider = User::factory()->for($f['org'])->for($other)->create(); $outsider->assignRole(Roles::CLIENT_MANAGER); Sanctum::actingAs($outsider, ['read']); $this->getJson('/api/v1/work-orders/'.$uuid)->assertNotFound();
    }

    public function test_schedule_preview_and_generation_are_staff_only_and_idempotent(): void
    {
        $f = $this->fixture(); ServicePlan::create(['organization_id' => $f['org']->id, 'client_id' => $f['client']->id, 'site_id' => $f['site']->id, 'service_type_id' => $f['service']->id, 'name' => 'API plan', 'interval_count' => 18, 'interval_unit' => 'days', 'next_due_date' => now()->toDateString(), 'generation_lead_days' => 18]);
        $payload = ['mode' => 'preview', 'start' => now()->toDateString(), 'end' => now()->toDateString()]; Sanctum::actingAs($f['manager'], ['read', 'write']); $this->postJson('/api/v1/schedule-batches', $payload)->assertForbidden(); $this->getJson('/api/v1/conflicts')->assertForbidden();
        Sanctum::actingAs($f['admin'], ['read', 'write']); $preview = $this->postJson('/api/v1/schedule-batches', $payload)->assertCreated()->assertJsonPath('data.mode', 'preview')->assertJsonPath('data.counts.eligible', 1); $this->assertSame(0, WorkOrder::count()); $this->getJson('/api/v1/schedule-batches/'.$preview->json('data.uuid'))->assertOk()->assertJsonPath('data.items.0.result', 'eligible');
        $this->postJson('/api/v1/schedule-batches', array_merge($payload, ['mode' => 'generate']))->assertCreated()->assertJsonPath('data.counts.created', 1); $this->assertSame(1, WorkOrder::count());
        $this->postJson('/api/v1/schedule-batches', array_merge($payload, ['mode' => 'generate']))->assertCreated()->assertJsonPath('data.counts.created', 0); $this->assertSame(1, WorkOrder::count());
    }

    public function test_conflict_resolution_uses_api_scoped_uuids_and_audit(): void
    {
        $f = $this->fixture(); Sanctum::actingAs($f['admin'], ['read', 'write']); $first = $this->postJson('/api/v1/work-orders', $this->orderPayload($f))->assertCreated()->json('data.uuid'); $second = $this->postJson('/api/v1/work-orders', $this->orderPayload($f))->assertCreated()->json('data.uuid'); $conflict = WorkOrderConflict::firstOrFail();
        $this->getJson('/api/v1/conflicts/'.$conflict->uuid)->assertOk()->assertJsonPath('data.status', 'open');
        $this->postJson('/api/v1/conflicts/'.$conflict->uuid.'/resolve', ['action' => 'keep_both', 'reason' => 'Distinct requests', 'confirmed' => true])->assertOk()->assertJsonPath('data.status', 'resolved');
        $this->assertDatabaseHas('work_order_conflict_events', ['work_order_conflict_id' => $conflict->id, 'event' => 'keep_both', 'reason' => 'Distinct requests']); $this->assertNotSame($first, $second);
        Sanctum::actingAs($f['manager'], ['read', 'write']); $this->postJson('/api/v1/conflicts/'.$conflict->uuid.'/resolve', ['action' => 'dismiss', 'reason' => 'Not allowed'])->assertForbidden();
    }

    public function test_visit_and_checklist_endpoints_use_staff_scope_and_exact_versions(): void
    {
        $f = $this->fixture(); $template = ChecklistTemplate::create(['organization_id' => $f['org']->id, 'service_type_id' => $f['service']->id, 'family_key' => 'api', 'name' => 'API checklist', 'version' => 1]); $item = ChecklistItem::create(['checklist_template_id' => $template->id, 'label' => 'Checked', 'input_type' => 'boolean', 'required' => true]);
        Sanctum::actingAs($f['admin'], ['read', 'write']); $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($f))->assertCreated(); $workOrderUuid = $order->json('data.uuid'); $workAsset = $order->json('data.work_order_assets.0.uuid'); $this->assertNotEmpty($workAsset);
        $this->postJson('/api/v1/work-order-assets/'.$workAsset.'/checklist-answers', ['item_uuid' => $item->uuid, 'value' => true])->assertCreated()->assertJsonPath('data.value.value', true)->assertJsonPath('data.item_uuid', $item->uuid);
        $visit = $this->postJson('/api/v1/work-orders/'.$workOrderUuid.'/visits', ['notes' => 'Staff only'])->assertCreated()->assertJsonPath('data.notes', 'Staff only'); $visitUuid = $visit->json('data.uuid');
        $this->postJson('/api/v1/visits/'.$visitUuid.'/check-in', ['latitude' => 9.02, 'longitude' => 38.75])->assertOk()->assertJsonPath('data.work_order_uuid', $workOrderUuid); $this->postJson('/api/v1/visits/'.$visitUuid.'/check-out', ['outcome' => 'Completed'])->assertOk()->assertJsonPath('data.outcome', 'Completed');
        Sanctum::actingAs($f['manager'], ['read', 'write']); $this->getJson('/api/v1/visits')->assertForbidden(); $this->postJson('/api/v1/work-orders/'.$workOrderUuid.'/visits')->assertForbidden(); $this->postJson('/api/v1/work-order-assets/'.$workAsset.'/checklist-answers', ['item_uuid' => $item->uuid, 'value' => true])->assertForbidden();
        $this->assertSame(1, Visit::count());
    }

    public function test_invoice_visibility_is_client_and_role_scoped(): void
    {
        $f = $this->fixture(); $invoice = Invoice::create(['organization_id' => $f['org']->id, 'client_id' => $f['client']->id, 'number' => 'INV-API', 'subtotal' => '10.00', 'tax' => '0.00', 'total' => '10.00', 'currency' => 'ETB', 'status' => 'draft']);
        Sanctum::actingAs($f['manager'], ['read']); $this->getJson('/api/v1/invoices')->assertOk()->assertJsonPath('data.0.uuid', $invoice->uuid); $this->getJson('/api/v1/invoices/'.$invoice->uuid)->assertOk()->assertJsonPath('data.total', '10.00');
        $outlet = User::factory()->for($f['org'])->for($f['client'])->create(); $outlet->assignRole(Roles::OUTLET_USER); Sanctum::actingAs($outlet, ['read']); $this->getJson('/api/v1/invoices')->assertForbidden();
        $other = Client::factory()->for($f['org'])->create(); $outsider = User::factory()->for($f['org'])->for($other)->create(); $outsider->assignRole(Roles::CLIENT_MANAGER); Sanctum::actingAs($outsider, ['read']); $this->getJson('/api/v1/invoices/'.$invoice->uuid)->assertNotFound();
    }
}
