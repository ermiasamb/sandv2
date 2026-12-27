<?php

namespace App\Domain\Service\Visits;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Domain\Identity\Roles;
use App\Domain\Identity\ScopeGuard;
use App\Models\User;
use App\Models\Visit;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

final class VisitService
{
    public function __construct(private RecordAudit $audit) {}

    public function create(User $actor, WorkOrder $order, array $data = []): Visit
    {
        ScopeGuard::staff($actor); ScopeGuard::site($actor, $order->site);
        if ($actor->hasRole(Roles::TECHNICIAN) && ! $order->assignments()->where('technician_id', $actor->id)->where('status', 'active')->exists()) throw new DomainException('You are not assigned to this work order.', 403);
        $technicians = $data['technician_ids'] ?? ($actor->hasRole(Roles::TECHNICIAN) ? [$actor->id] : []);
        foreach (User::whereIn('id', $technicians)->get() as $technician) if (! $technician->hasStaffAccess() || ! $technician->hasRole(Roles::TECHNICIAN) || $technician->organization_id !== $order->organization_id) throw new DomainException('Select active technicians in this organization.', 403);
        if (count($technicians) !== User::whereIn('id', $technicians)->count()) throw new DomainException('A selected technician does not exist.', 422);
        return DB::transaction(function () use ($actor, $order, $data, $technicians): Visit {
            $visit = Visit::create(['work_order_id' => $order->id, 'created_by' => $actor->id, 'notes' => $data['notes'] ?? null]);
            $visit->technicians()->sync($technicians);
            $this->audit->handle($actor, 'visit.created', 'admin_panel', $visit, null, $visit->getAttributes());
            return $visit;
        });
    }

    public function checkIn(User $actor, Visit $visit, array $data = []): Visit
    {
        $this->authorize($actor, $visit);
        if ($visit->checked_in_at) throw new DomainException('This visit is already checked in.', 409);
        $visit->update(['checked_in_at' => now(), 'latitude' => $data['latitude'] ?? null, 'longitude' => $data['longitude'] ?? null]);
        $this->audit->handle($actor, 'visit.checked_in', 'admin_panel', $visit, null, $visit->getAttributes());
        return $visit;
    }

    public function checkOut(User $actor, Visit $visit, array $data = []): Visit
    {
        $this->authorize($actor, $visit);
        if (! $visit->checked_in_at || $visit->checked_out_at) throw new DomainException('Visit must be checked in and not already closed.', 409);
        $visit->update(['checked_out_at' => now(), 'outcome' => $data['outcome'] ?? null, 'signer_name' => $data['signer_name'] ?? null, 'notes' => $data['notes'] ?? $visit->notes]);
        $this->audit->handle($actor, 'visit.checked_out', 'admin_panel', $visit, null, $visit->getAttributes());
        return $visit;
    }

    private function authorize(User $actor, Visit $visit): void
    {
        ScopeGuard::staff($actor); ScopeGuard::site($actor, $visit->workOrder->site);
        if ($actor->hasRole(Roles::TECHNICIAN) && ! $visit->technicians()->whereKey($actor->id)->exists()) throw new DomainException('This visit is assigned to another technician.', 403);
    }
}
