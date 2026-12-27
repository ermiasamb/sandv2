<?php

namespace Tests\Feature;

use App\Domain\Assets\AssetService;
use App\Domain\Billing\BillingService;
use App\Domain\Checklists\ChecklistService;
use App\Domain\DomainException;
use App\Domain\Identity\Roles;
use App\Domain\Scheduling\SchedulingService;
use App\Domain\Service\Requests\ServiceRequestService;
use App\Domain\Service\Visits\AttachmentService;
use App\Domain\Service\Visits\VisitService;
use App\Domain\Service\WorkOrders\ConflictService;
use App\Domain\Service\WorkOrders\WorkOrderService;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetModel;
use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\Client;
use App\Models\Organization;
use App\Models\PriceRule;
use App\Models\ServicePlan;
use App\Models\ServiceType;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderConflict;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MilestoneWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (Roles::PERMISSIONS as $permission) Permission::findOrCreate($permission, 'web');
        $roles = [Roles::ADMIN => Roles::PERMISSIONS, Roles::DISPATCHER => ['create work orders', 'dispatch work orders', 'resolve conflicts', 'view work orders', 'create service requests'], Roles::SUPERVISOR => ['verify work orders', 'view work orders'], Roles::TECHNICIAN => ['view work orders'], Roles::FINANCE => ['view invoices', 'manage billing'], Roles::CLIENT_MANAGER => ['create service requests'], Roles::OUTLET_USER => ['create service requests']];
        foreach ($roles as $role => $permissions) Role::findOrCreate($role, 'web')->syncPermissions($permissions);
    }

    private function fixture(): array
    {
        $org = Organization::factory()->create(['settings' => ['generation_lead_days' => 18, 'matching_window_days' => 0]]);
        $client = Client::factory()->for($org)->create(); $site = Site::factory()->for($org)->for($client)->create(); $category = AssetCategory::factory()->for($org)->create(); $model = AssetModel::factory()->for($org)->for($category, 'category')->create();
        $asset = Asset::factory()->for($org)->for($client)->for($site)->for($category, 'category')->for($model, 'model')->create();
        $service = ServiceType::create(['organization_id' => $org->id, 'code' => 'PM', 'name' => 'Preventive maintenance', 'matching_group' => 'pm']);
        $admin = User::factory()->for($org)->create(); $admin->assignRole(Roles::ADMIN);
        return compact('org', 'client', 'site', 'category', 'model', 'asset', 'service', 'admin');
    }

    private function order(array $f, ?string $origin = 'manual', ?array $overrides = []): array
    {
        return app(WorkOrderService::class)->create($f['admin'], array_merge(['site_id' => $f['site']->id, 'service_type_id' => $f['service']->id, 'asset_ids' => [$f['asset']->id], 'due_date' => now()->toDateString()], $overrides), $origin);
    }

    public function test_asset_create_move_qr_and_timeline_are_scoped(): void
    {
        $f = $this->fixture(); $service = app(AssetService::class); $other = Site::factory()->for($f['org'])->for($f['client'])->create();
        $created = $service->save($f['admin'], ['client_id' => $f['client']->id, 'site_id' => $f['site']->id, 'category_id' => $f['category']->id, 'model_id' => $f['model']->id, 'name' => 'New cooler', 'ownership' => 'client', 'status' => 'active']);
        $this->assertNotEmpty($created->qr_code); $this->assertStringContainsString('<svg', $service->qrSvg($created));
        $movement = $service->move($f['admin'], $created, $other->id, 'Relocation');
        $this->assertEquals($f['site']->id, $movement->from_site_id); $this->assertEquals($other->id, $created->fresh()->site_id); $this->assertCount(1, $created->movements);
        $this->expectException(DomainException::class); $service->move($f['admin'], $created->fresh(), $other->id, 'Duplicate');
    }

    public function test_manual_duplicate_is_held_and_generated_is_suppressed(): void
    {
        $f = $this->fixture(); $generated = $this->order($f, 'scheduler')['work_order']; $manual = $this->order($f)['work_order'];
        $this->assertTrue($generated->fresh()->dispatch_hold); $this->assertDatabaseHas('work_order_conflicts', ['primary_work_order_id' => $manual->id, 'secondary_work_order_id' => $generated->id, 'type' => 'duplicate_demand']);
        $result = $this->order($f, 'scheduler'); $this->assertNull($result['work_order']); $this->assertEquals($manual->id, $result['matched']->id);
        $second = $this->order($f)['work_order']; $this->assertTrue($second->dispatch_hold); $this->assertDatabaseHas('work_order_conflicts', ['type' => 'manual_manual']);
    }

    public function test_manual_manual_conflict_can_be_explicitly_resolved(): void
    {
        $f = $this->fixture(); $first = $this->order($f)['work_order']; $second = $this->order($f)['work_order']; $conflict = WorkOrderConflict::where('type', 'manual_manual')->firstOrFail();
        $resolved = app(ConflictService::class)->resolve($f['admin'], $conflict, 'keep_both', 'Reviewed separately', ['confirmed' => true]);
        $this->assertSame('resolved', $resolved->status); $this->assertFalse($first->fresh()->dispatch_hold); $this->assertFalse($second->fresh()->dispatch_hold); $this->assertNotNull($resolved->resolved_at);
    }

    public function test_matching_window_and_terminal_orders_are_respected(): void
    {
        $f = $this->fixture(); $first = $this->order($f)['work_order']; $next = $this->order($f, 'manual', ['due_date' => now()->addDays(2)->toDateString()])['work_order'];
        $this->assertFalse($next->dispatch_hold); $this->assertSame(1, app(WorkOrderService::class)->matches($f['site'], $f['service'], [$f['asset']->id], now()->toDateString(), 0)->count());
        $this->assertSame(2, app(WorkOrderService::class)->matches($f['site'], $f['service'], [$f['asset']->id], now()->toDateString(), 2)->count());
        $first->update(['status' => 'verified']); $this->assertSame(0, app(WorkOrderService::class)->matches($f['site'], $f['service'], [$f['asset']->id], now()->toDateString(), 0)->count());
    }

    public function test_service_request_scope_and_conversion(): void
    {
        $f = $this->fixture(); $manager = User::factory()->for($f['org'])->for($f['client'])->create(); $manager->assignRole(Roles::CLIENT_MANAGER);
        $request = app(ServiceRequestService::class)->create($manager, ['site_id' => $f['site']->id, 'asset_id' => $f['asset']->id, 'subject' => 'Cooler issue', 'description' => 'Not cooling', 'priority' => 'high']);
        $this->assertSame('portal', $request->source_channel); $order = $this->order($f, 'manual', ['service_request_id' => $request->id])['work_order']; $this->assertSame('converted', $request->fresh()->status); $this->assertEquals($request->id, $order->service_request_id);
    }

    public function test_status_history_and_invalid_transition(): void
    {
        $f = $this->fixture(); $order = $this->order($f)['work_order']; $updated = app(WorkOrderService::class)->transition($f['admin'], $order, 'scheduled'); $this->assertSame('scheduled', $updated->status); $this->assertDatabaseHas('status_histories', ['work_order_id' => $order->id, 'from_status' => 'new', 'to_status' => 'scheduled']);
        $this->expectException(DomainException::class); app(WorkOrderService::class)->transition($f['admin'], $updated, 'verified');
    }

    public function test_schedule_preview_is_non_mutating_and_generation_is_idempotent(): void
    {
        $f = $this->fixture(); $plan = ServicePlan::create(['organization_id' => $f['org']->id, 'client_id' => $f['client']->id, 'site_id' => $f['site']->id, 'service_type_id' => $f['service']->id, 'name' => 'Monthly PM', 'interval_count' => 18, 'interval_unit' => 'days', 'next_due_date' => now()->toDateString(), 'generation_lead_days' => 18]);
        $preview = app(SchedulingService::class)->run($f['org'], $f['admin'], 'preview', now()->toDateString(), now()->toDateString()); $this->assertSame(1, $preview->counts['eligible']); $this->assertSame(0, WorkOrder::count());
        $generate = app(SchedulingService::class)->run($f['org'], $f['admin'], 'generate', now()->toDateString(), now()->toDateString()); $this->assertSame(1, $generate->counts['created']); $this->assertSame(1, WorkOrder::count());
        $plan->fresh()->update(['next_due_date' => now()->toDateString()]); $again = app(SchedulingService::class)->run($f['org'], $f['admin'], 'generate', now()->toDateString(), now()->toDateString()); $this->assertSame(1, $again->counts['duplicate']); $this->assertSame(1, WorkOrder::count());
    }

    public function test_resource_overlap_is_recorded(): void
    {
        $f = $this->fixture(); $tech = User::factory()->for($f['org'])->create(); $tech->assignRole(Roles::TECHNICIAN); $first = $this->order($f)['work_order']; $second = $this->order($f, 'manual', ['due_date' => now()->addDays(3)->toDateString()])['work_order'];
        $start = now()->addHours(1)->toDateTimeString(); $end = now()->addHours(2)->toDateTimeString();
        app(WorkOrderService::class)->assign($f['admin'], $first, $tech->id, $start, $end);
        try { app(WorkOrderService::class)->assign($f['admin'], $second, $tech->id, $start, $end); $this->fail('Expected overlap'); } catch (DomainException $e) { $this->assertSame(409, $e->status); }
        $this->assertDatabaseHas('work_order_conflicts', ['type' => 'resource_overlap']); $this->assertTrue($second->fresh()->dispatch_hold);
    }

    public function test_required_checklist_blocks_verification_and_billing_uses_snapshot(): void
    {
        $f = $this->fixture(); $template = ChecklistTemplate::create(['organization_id' => $f['org']->id, 'service_type_id' => $f['service']->id, 'category_id' => $f['category']->id, 'family_key' => 'pm', 'name' => 'PM checklist', 'version' => 1]); $item = ChecklistItem::create(['checklist_template_id' => $template->id, 'label' => 'Power test', 'input_type' => 'boolean', 'required' => true]);
        $order = $this->order($f)['work_order']; $this->assertNotNull($template->fresh()->locked_at); $asset = $order->workOrderAssets()->first();
        try { app(ChecklistService::class)->assertComplete($order); $this->fail('Expected missing checklist to fail'); } catch (DomainException $e) { $this->assertStringContainsString('Required checklist', $e->getMessage()); }
        app(ChecklistService::class)->answer($f['admin'], $asset, $item->id, true); app(ChecklistService::class)->assertComplete($order);
        PriceRule::create(['organization_id' => $f['org']->id, 'service_type_id' => $f['service']->id, 'basis' => 'per_asset', 'price' => '100.25', 'tax_rate' => '15.000', 'currency' => 'ETB', 'valid_from' => now()->subDay()]);
        $order->update(['status' => 'completed']); $verified = app(WorkOrderService::class)->transition($f['admin'], $order, 'verified'); $this->assertSame('verified', $verified->status); $this->assertSame('115.29', $verified->charges()->first()->amount); $this->assertSame('100.25', $verified->charges()->first()->price_snapshot['price']);
        $invoice = app(BillingService::class)->invoice($f['admin'], $f['client']->id); $this->assertSame('115.29', $invoice->total);
    }

    public function test_visits_and_private_evidence(): void
    {
        Storage::fake('evidence'); $f = $this->fixture(); $order = $this->order($f)['work_order']; $visit = app(VisitService::class)->create($f['admin'], $order); app(VisitService::class)->checkIn($f['admin'], $visit); $visit = app(VisitService::class)->checkOut($f['admin'], $visit, ['outcome' => 'fixed']); $this->assertNotNull($visit->checked_out_at);
        $attachment = app(AttachmentService::class)->store($f['admin'], $visit, UploadedFile::fake()->createWithContent('before.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"), 'before'); $this->assertTrue(Storage::disk('evidence')->exists($attachment->path)); $this->actingAs($f['admin'])->get('/evidence/'.$attachment->uuid)->assertOk();
    }
}
