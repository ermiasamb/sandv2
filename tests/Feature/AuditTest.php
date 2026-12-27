<?php

namespace Tests\Feature;

use App\Domain\Audit\Actions\RecordAudit;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_records_actor_before_after_reason_and_correlation(): void
    {
        $organization = Organization::factory()->create();
        $actor = User::factory()->for($organization)->create();
        $event = app(RecordAudit::class)->handle($actor, 'test.change', 'admin_panel', $actor, ['status' => 'old'], ['status' => 'new'], 'Reviewed', '00000000-0000-4000-8000-000000000001');
        $this->assertDatabaseHas('audit_events', ['id' => $event->id, 'organization_id' => $organization->id, 'actor_id' => $actor->id, 'event' => 'test.change', 'channel' => 'admin_panel', 'reason' => 'Reviewed', 'correlation_id' => '00000000-0000-4000-8000-000000000001']);
        $this->assertSame(['status' => 'old'], $event->fresh()->before);
        $this->assertSame(['status' => 'new'], $event->fresh()->after);
        $this->assertNotNull($event->uuid);
    }
}
