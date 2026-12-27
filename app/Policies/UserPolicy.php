<?php

namespace App\Policies;

use App\Domain\Identity\Roles;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool { return $user->hasStaffAccess() && $user->can('manage users'); }
    public function view(User $user, User $target): bool { return $user->is_active && ($user->id === $target->id || ($user->organization_id === $target->organization_id && (($user->hasStaffAccess() && $user->can('manage users')) || ($user->hasClientAccess() && $user->hasRole(Roles::CLIENT_MANAGER) && $user->client_id === $target->client_id)))); }
    public function create(User $user): bool { return $user->hasStaffAccess() && $user->can('manage users'); }
    public function update(User $user, User $target): bool { return $user->is_active && ($user->id === $target->id || ($user->organization_id === $target->organization_id && $user->hasStaffAccess() && $user->can('manage users'))); }
    public function delete(User $user, User $target): bool { return false; }
}
