<?php

namespace App\Policies;

use App\Domain\Identity\Roles;
use App\Models\User;
use App\Models\Visit;

class VisitPolicy
{
    public function viewAny(User $user): bool { return $user->hasStaffAccess(); }
    public function view(User $user, Visit $visit): bool { return $user->hasStaffAccess() && $visit->workOrder->organization_id === $user->organization_id && (! $user->hasRole(Roles::TECHNICIAN) || $visit->technicians()->whereKey($user->id)->exists()); }
    public function create(User $user): bool { return $user->hasStaffAccess(); }
    public function update(User $user, Visit $visit): bool { return $this->view($user, $visit); }
    public function delete(User $user, Visit $visit): bool { return false; }
}
