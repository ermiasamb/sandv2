<?php
namespace Tests\Feature;
use App\Domain\Archive\ArchiveService;
use App\Domain\DomainException;
use App\Domain\Identity\Roles;
use App\Domain\Reporting\ReportService;
use App\Domain\Service\Requests\ServiceRequestService;
use App\Domain\Service\WorkOrders\WorkOrderService;
use App\Jobs\ReportExportJob;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ArchiveRecord;
use App\Models\Attachment;
use App\Models\Client;
use App\Models\LegacyRecord;
use App\Models\Organization;
use App\Models\ReportExport;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\Site;
use App\Models\StatusHistory;
use App\Models\SyncReceipt;
use App\Models\User;
use App\Models\Visit;
use App\Models\WorkOrder;
use App\Models\WorkOrderArchiveIndex;
use App\Models\WorkOrderAsset;
use App\Models\WorkOrderConflict;
use App\Notifications\OperationalNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
class OperationalSafetyTest extends TestCase
{
    use RefreshDatabase;
    private function fixture(): array
    {
        foreach (Roles::PERMISSIONS as $permission) Permission::findOrCreate($permission, 'web');
        foreach ([Roles::ADMIN, Roles::DISPATCHER, Roles::CLIENT_MANAGER, Roles::OUTLET_USER] as $role) Role::findOrCreate($role, 'web');
        $org = Organization::factory()->create(); $client = Client::factory()->for($org)->create(); $site = Site::factory()->for($org)->for($client)->create(); $category = AssetCategory::factory()->for($org)->create(); $asset = Asset::factory()->for($org)->for($client)->for($site)->for($category, 'category')->create(); $service = ServiceType::create(['organization_id' => $org->id, 'code' => 'PM', 'name' => 'Maintenance']);
        $admin = User::factory()->for($org)->create(); $admin->assignRole(Roles::ADMIN); $manager = User::factory()->for($org)->for($client)->create(); $manager->assignRole(Roles::CLIENT_MANAGER);
        return compact('org', 'client', 'site', 'category', 'asset', 'service', 'admin', 'manager');
    }
    private function order(array $f, string $status = 'new', ?string $updated = null): WorkOrder
    {
        $order = WorkOrder::create(['organization_id' => $f['org']->id, 'client_id' => $f['client']->id, 'site_id' => $f['site']->id, 'service_type_id' => $f['service']->id, 'number' => 'WO-'.Str::uuid(), 'origin' => 'manual', 'source_channel' => 'admin_panel', 'priority' => 'normal', 'status' => $status, 'due_date' => now()->subMonths(60), 'internal_notes' => 'STAFF SECRET']);
        if ($updated) DB::table('work_orders')->where('id', $order->id)->update(['updated_at' => $updated]);
        return $order;
    }
    public function test_large_reports_queue_and_small_reports_escape_csv(): void
    {
        $f = $this->fixture(); Storage::fake('evidence'); Queue::fake();
        for ($i = 0; $i < 501; $i++) ServiceRequest::create(['organization_id' => $f['org']->id, 'client_id' => $f['client']->id, 'site_id' => $f['site']->id, 'request_number' => 'SR-'.$i, 'subject' => $i === 0 ? '=HYPERLINK("bad")' : 'Request '.$i, 'description' => 'Test', 'status' => 'new']);
        $queued = app(ReportService::class)->export($f['admin'], 'service_requests'); $this->assertSame('queued', $queued->status); Queue::assertPushed(ReportExportJob::class);
        app(ReportService::class)->fill($f['admin'], $queued); $this->assertSame('completed', $queued->fresh()->status); $this->assertSame(501, $queued->fresh()->row_count); $this->assertStringContainsString("'=HYPERLINK", Storage::disk('evidence')->get($queued->fresh()->path));
        $other = User::factory()->for($f['org'])->create(); $other->assignRole(Roles::DISPATCHER); $this->assertFalse(ReportExport::visibleTo($other)->whereKey($queued->id)->exists());
    }
    public function test_idempotency_replays_and_rejects_payload_changes(): void
    {
        $f = $this->fixture(); Sanctum::actingAs($f['manager'], ['read', 'write']); Notification::fake();
        $payload = ['site_uuid' => $f['site']->uuid, 'asset_uuid' => $f['asset']->uuid, 'subject' => 'Test request', 'description' => 'Description'];
        $first = $this->postJson('/api/v1/service-requests', $payload, ['Idempotency-Key' => 'request-one'])->assertCreated();
        $this->postJson('/api/v1/service-requests', array_reverse($payload, true), ['Idempotency-Key' => 'request-one'])->assertCreated()->assertJsonPath('data.uuid', $first->json('data.uuid'));
        $this->postJson('/api/v1/service-requests', array_merge($payload, ['subject' => 'Changed']), ['Idempotency-Key' => 'request-one'])->assertStatus(409);
        $this->assertSame(1, ServiceRequest::count()); $this->assertSame(1, SyncReceipt::count());
        $other = User::factory()->for($f['org'])->for($f['client'])->create(); $other->assignRole(Roles::CLIENT_MANAGER); Sanctum::actingAs($other, ['read', 'write']);
        $this->postJson('/api/v1/service-requests', $payload, ['Idempotency-Key' => 'request-one'])->assertCreated(); $this->assertSame(2, ServiceRequest::count());
    }
    public function test_notifications_are_scoped_to_staff_and_archive_never_exposes_nested_private_fields(): void
    {
        $f = $this->fixture(); Notification::fake(); $dispatcher = User::factory()->for($f['org'])->create(); $dispatcher->assignRole(Roles::DISPATCHER); $otherOrg = Organization::factory()->create(); $foreign = User::factory()->for($otherOrg)->create(); $foreign->assignRole(Roles::DISPATCHER);
        app(ServiceRequestService::class)->create($f['manager'], ['site_id' => $f['site']->id, 'subject' => 'Issue', 'description' => 'Details']);
        Notification::assertSentTo($f['admin'], OperationalNotification::class); Notification::assertSentTo($dispatcher, OperationalNotification::class); Notification::assertNotSentTo($foreign, OperationalNotification::class); Notification::assertNotSentTo($f['manager'], OperationalNotification::class);
        $old = now()->subMonths(60)->toDateString(); $order = $this->order($f, 'verified', $old); WorkOrderAsset::create(['work_order_id' => $order->id, 'asset_id' => $f['asset']->id]); $visit = Visit::create(['work_order_id' => $order->id, 'checked_in_at' => now()->subDays(2), 'checked_out_at' => now()->subDay(), 'notes' => 'PRIVATE VISIT', 'signer_name' => 'PRIVATE SIGNER']); StatusHistory::create(['work_order_id' => $order->id, 'to_status' => 'verified', 'source' => 'admin_panel', 'reason' => 'PRIVATE HISTORY', 'changed_at' => now()->subDay()]);
        $batch = app(ArchiveService::class)->run($f['admin'], $f['org'], now()->subMonthsNoOverflow(48)->toDateString()); $this->assertSame(1, $batch->verified_count); $this->assertSame('completed', $batch->status); $this->assertDatabaseHas('work_orders', ['id' => $order->id]); $record = ArchiveRecord::where('work_order_id', $order->id)->firstOrFail(); $this->assertFalse($record->update(['checksum' => 'changed'])); $this->assertFalse($record->delete());
        Sanctum::actingAs($f['manager'], ['read']); $response = $this->getJson('/api/v1/archive/'.$order->uuid)->assertOk(); $response->assertJsonPath('data.read_only', true); $response->assertJsonMissingPath('data.payload.internal_notes')->assertJsonMissingPath('data.payload.visits.0.notes')->assertJsonMissingPath('data.payload.visits.0.signer_name')->assertJsonMissingPath('data.payload.histories.0.reason')->assertJsonMissingPath('data.payload.assets.0.pivot');
        $otherClient = Client::factory()->for($f['org'])->create(); $outsider = User::factory()->for($f['org'])->for($otherClient)->create(); $outsider->assignRole(Roles::CLIENT_MANAGER); Sanctum::actingAs($outsider, ['read']); $this->getJson('/api/v1/archive/'.$order->uuid)->assertNotFound();
    }
    public function test_archive_excludes_open_conflicts_pending_evidence_and_recent_history(): void
    {
        $f = $this->fixture(); Storage::fake('evidence'); Storage::fake('archive'); $old = now()->subMonths(60)->toDateString(); $order = $this->order($f, 'verified', $old); $recent = $this->order($f, 'verified'); $conflict = WorkOrderConflict::create(['organization_id' => $f['org']->id, 'type' => 'manual_manual', 'status' => 'open', 'primary_work_order_id' => $order->id, 'details' => [], 'detected_at' => now()]);
        $batch = app(ArchiveService::class)->run($f['admin'], $f['org'], now()->subMonthsNoOverflow(48)->toDateString()); $this->assertSame(0, $batch->selected_count);
        $conflict->update(['status' => 'resolved']); Storage::disk('evidence')->put('evidence/test.pdf', 'private'); Attachment::create(['organization_id' => $f['org']->id, 'attachable_type' => WorkOrder::class, 'attachable_id' => $order->id, 'kind' => 'document', 'disk' => 'evidence', 'path' => 'evidence/test.pdf', 'original_name' => 'test.pdf', 'mime' => 'application/pdf', 'size' => 7, 'checksum' => hash('sha256', 'private'), 'processed_at' => null]);
        $batch = app(ArchiveService::class)->run($f['admin'], $f['org'], now()->subMonthsNoOverflow(48)->toDateString()); $this->assertSame(0, $batch->selected_count); Attachment::query()->update(['processed_at' => now()]);
        $batch = app(ArchiveService::class)->run($f['admin'], $f['org'], now()->subMonthsNoOverflow(48)->toDateString()); $this->assertSame(1, $batch->verified_count); $this->assertFalse(WorkOrderArchiveIndex::where('work_order_uuid', $recent->uuid)->exists()); $attachment = Attachment::firstOrFail(); $path = 'evidence/'.$order->uuid.'/'.$attachment->uuid; Storage::disk('archive')->assertExists($path); $this->assertSame(hash('sha256', 'private'), $batch->manifest[0]['files'][0]['checksum']); Sanctum::actingAs($f['admin'], ['read']); $this->get('/api/v1/archive/'.$order->uuid.'/attachments/'.$attachment->uuid)->assertOk()->assertDownload('test.pdf'); Sanctum::actingAs($f['manager'], ['read']); $this->getJson('/api/v1/archive/'.$order->uuid.'/attachments/'.$attachment->uuid)->assertForbidden();
    }
    public function test_legacy_cli_defaults_to_dry_run_and_commit_is_idempotent(): void
    {
        $f = $this->fixture(); $path = storage_path('framework/testing/legacy-'.Str::uuid().'.csv'); if (! is_dir(dirname($path))) mkdir(dirname($path), 0777, true); file_put_contents($path, "legacy_id,source_table,serial_number\n1,job,ABC\n2,job,ABC\n");
        $this->assertSame(0, Artisan::call('legacy:import', ['file' => $path, '--actor' => $f['admin']->email])); $this->assertSame(0, LegacyRecord::count());
        $this->assertSame(0, Artisan::call('legacy:import', ['file' => $path, '--actor' => $f['admin']->email, '--commit' => true])); $this->assertSame(2, LegacyRecord::count());
        $this->assertSame(0, Artisan::call('legacy:import', ['file' => $path, '--actor' => $f['admin']->email, '--commit' => true])); $this->assertSame(2, LegacyRecord::count()); unlink($path);
    }
    public function test_cron_heartbeat_is_recorded_for_operational_monitoring(): void
    {
        $this->assertNull(\Illuminate\Support\Facades\Cache::get('operations.cron.last_run')); $this->assertSame(0, Artisan::call('operations:heartbeat')); $this->assertNotNull(\Illuminate\Support\Facades\Cache::get('operations.cron.last_run'));
    }
    public function test_explicit_hold_can_be_released_without_clearing_open_conflicts(): void
    {
        $f = $this->fixture(); $order = $this->order($f); $service = app(WorkOrderService::class); $service->transition($f['admin'], $order, 'on_hold', 'Waiting for access'); $service->transition($f['admin'], $order->fresh(), 'new'); $this->assertFalse($order->fresh()->dispatch_hold);
        WorkOrderConflict::create(['organization_id' => $f['org']->id, 'type' => 'manual_manual', 'status' => 'open', 'primary_work_order_id' => $order->id, 'details' => [], 'detected_at' => now()]); $order->update(['dispatch_hold' => true, 'status' => 'on_hold']);
        $this->expectException(DomainException::class); $service->transition($f['admin'], $order->fresh(), 'new');
    }
}
