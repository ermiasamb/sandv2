<?php

namespace App\Policies;

use App\Domain\Identity\Roles;
use App\Models\User;
use App\Models\WorkOrderConflict;

class ConflictPolicy
{
    public function viewAny(User $user): bool { return $user->hasStaffAccess() && $user->can('view work orders'); }
    public function view(User $user, WorkOrderConflict $conflict): bool { return $this->viewAny($user) && $conflict->organization_id === $user->organization_id; }
    public function resolve(User $user, WorkOrderConflict $conflict): bool { return $this->view($user, $conflict) && $user->hasAnyRole([Roles::ADMIN, Roles::DISPATCHER, Roles::SUPERVISOR]) && $user->can('resolve conflicts'); }
}
