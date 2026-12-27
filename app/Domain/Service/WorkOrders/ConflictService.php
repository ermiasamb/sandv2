<?php

namespace App\Domain\Service\WorkOrders;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Domain\Identity\Roles;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderConflict;
use App\Models\WorkOrderConflictEvent;
use Illuminate\Support\Facades\DB;

final class ConflictService
{
    public function __construct(private RecordAudit $audit) {}

    public function record(WorkOrder $primary, ?WorkOrder $secondary, string $type, array $details, ?User $actor = null): WorkOrderConflict
    {
        $ids = array_filter([$primary->id, $secondary?->id]); sort($ids);
        $key = hash('sha256', $type.':'.implode(':', $ids));
        $existing = WorkOrderConflict::where('open_key', $key)->first();
        if ($existing) return $existing;

        return DB::transaction(function () use ($primary, $secondary, $type, $details, $actor, $key): WorkOrderConflict {
            $conflict = WorkOrderConflict::create([
                'organization_id' => $primary->organization_id, 'type' => $type, 'status' => 'open', 'open_key' => $key,
                'primary_work_order_id' => $primary->id, 'secondary_work_order_id' => $secondary?->id,
                'service_plan_id' => $primary->service_plan_id ?? $secondary?->service_plan_id,
                'schedule_batch_id' => $primary->schedule_batch_id ?? $secondary?->schedule_batch_id,
                'details' => $details, 'detected_at' => now(),
            ]);
            WorkOrderConflictEvent::create(['work_order_conflict_id' => $conflict->id, 'actor_id' => $actor?->id, 'event' => 'detected', 'after' => $details, 'occurred_at' => now()]);
            $this->audit->handle($actor, 'conflict.detected', $actor ? 'admin_panel' : 'scheduler', $conflict, null, $details);
            $recipients = User::where('organization_id', $primary->organization_id)->whereNull('client_id')->where('is_active', true)->role([Roles::ADMIN, Roles::DISPATCHER, Roles::SUPERVISOR])->get();
            foreach ($recipients as $recipient) $recipient->notify(new \App\Notifications\OperationalNotification('Work-order conflict detected', $type.' requires review for '.$primary->number, route('filament.admin.resources.conflicts.view', $conflict->uuid)));
            return $conflict;
        });
    }

    public function resolve(User $actor, WorkOrderConflict $conflict, string $action, string $reason, array $data = []): WorkOrderConflict
    {
        if (! $actor->hasStaffAccess() || ! $actor->hasAnyRole([Roles::ADMIN, Roles::DISPATCHER, Roles::SUPERVISOR]) || ! $actor->can('resolve conflicts')) throw new DomainException('Only authorized dispatch staff may resolve conflicts.', 403);
        if ($conflict->organization_id !== $actor->organization_id) throw new DomainException('The conflict is outside your organization.', 403);
        if (trim($reason) === '') throw new DomainException('A resolution reason is required.');
        if (! in_array($action, ['cancel_generated', 'reschedule', 'reassign', 'keep_both', 'dismiss'], true)) throw new DomainException('Unsupported conflict resolution.');

        return DB::transaction(function () use ($actor, $conflict, $action, $reason, $data): WorkOrderConflict {
            $conflict = WorkOrderConflict::whereKey($conflict->id)->lockForUpdate()->firstOrFail();
            if ($conflict->status !== 'open') throw new DomainException('This conflict is already resolved.', 409);
            $before = $conflict->getAttributes();
            $primary = $conflict->primary()->lockForUpdate()->firstOrFail();
            $secondary = $conflict->secondary()->lockForUpdate()->first();
            $generated = collect([$primary, $secondary])->first(fn ($order) => $order?->origin === 'scheduler');

            if ($action === 'cancel_generated') {
                if (! $generated) throw new DomainException('There is no generated work order to cancel.');
                app(WorkOrderService::class)->transition($actor, $generated, 'cancelled', $reason, 'conflict_resolution');
            } elseif ($action === 'reschedule') {
                $target = $generated ?? $primary;
                if (empty($data['due_date'])) throw new DomainException('A new due date is required.');
                $target->update(['due_date' => $data['due_date'], 'scheduled_start' => $data['scheduled_start'] ?? null, 'scheduled_end' => $data['scheduled_end'] ?? null]);
            } elseif ($action === 'reassign') {
                $target = isset($data['work_order_id']) ? WorkOrder::findOrFail($data['work_order_id']) : $primary;
                if (! in_array($target->id, [$primary->id, $secondary?->id], true)) throw new DomainException('The assignment target is not part of this conflict.');
                if (empty($data['technician_id']) || empty($data['starts_at']) || empty($data['ends_at'])) throw new DomainException('Technician and a complete window are required.');
                app(WorkOrderService::class)->assign($actor, $target, (int) $data['technician_id'], $data['starts_at'], $data['ends_at'], true);
            } elseif ($action === 'keep_both') {
                if (empty($data['confirmed'])) throw new DomainException('Explicit confirmation is required to keep both work orders.');
                if ($primary->assignments()->where('status', 'active')->exists() && $secondary?->assignments()->where('status', 'active')->exists()) {
                    foreach ($primary->assignments()->where('status', 'active')->get() as $assignment) {
                        $overlap = $secondary->assignments()->where('status', 'active')->where('technician_id', $assignment->technician_id)->where('starts_at', '<', $assignment->ends_at)->where('ends_at', '>', $assignment->starts_at)->exists();
                        if ($overlap) throw new DomainException('Resolve technician overlap before keeping both work orders.', 409);
                    }
                }
            }

            $conflict->update(['status' => $action === 'dismiss' ? 'dismissed' : 'resolved', 'open_key' => null, 'resolved_by' => $actor->id, 'resolved_at' => now(), 'resolution' => $action, 'reason' => $reason]);
            foreach ([$primary, $secondary] as $order) {
                if (! $order) continue;
                $open = WorkOrderConflict::where('status', 'open')->where(fn ($q) => $q->where('primary_work_order_id', $order->id)->orWhere('secondary_work_order_id', $order->id))->exists();
                $order->update(['conflict_state' => $open ? 'open' : $conflict->status, 'dispatch_hold' => $open ? true : false, 'hold_reason' => $open ? $order->hold_reason : null]);
            }
            WorkOrderConflictEvent::create(['work_order_conflict_id' => $conflict->id, 'actor_id' => $actor->id, 'event' => $action, 'before' => $before, 'after' => $conflict->getAttributes(), 'reason' => $reason, 'occurred_at' => now()]);
            $this->audit->handle($actor, 'conflict.resolved', 'admin_panel', $conflict, $before, $conflict->getAttributes(), $reason);
            return $conflict->fresh();
        });
    }
}
