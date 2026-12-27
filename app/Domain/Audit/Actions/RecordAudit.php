<?php

namespace App\Domain\Audit\Actions;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Support\Str;

final class RecordAudit
{
    public function handle(?User $actor, string $event, string $channel, ?object $record = null, ?array $before = null, ?array $after = null, ?string $reason = null, ?string $correlationId = null): AuditEvent
    {
        return AuditEvent::create([
            'organization_id' => $actor?->organization_id ?? $record?->organization_id, 'actor_id' => $actor?->id, 'event' => $event,
            'auditable_type' => $record ? $record::class : null, 'auditable_id' => $record?->id,
            'channel' => $channel, 'correlation_id' => $correlationId ?? (string) Str::uuid(),
            'before' => $before, 'after' => $after, 'reason' => $reason, 'created_at' => now(),
        ]);
    }
}
