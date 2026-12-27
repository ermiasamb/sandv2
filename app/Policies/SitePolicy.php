<?php

namespace App\Policies;

use App\Domain\Identity\Roles;
use App\Models\Site;
use App\Models\User;

class SitePolicy
{
    public function viewAny(User $user): bool { return $user->hasStaffAccess() || $user->hasClientAccess(); }
    public function view(User $user, Site $site): bool
    {
        if (! $user->is_active || $user->organization_id !== $site->organization_id) return false;
        if ($user->hasStaffAccess()) return true;
        if (! $user->hasClientAccess() || $user->client_id !== $site->client_id) return false;
        return $user->hasRole(Roles::CLIENT_MANAGER) || $user->sites()->whereKey($site->id)->exists();
    }
    public function create(User $user): bool { return $user->hasStaffAccess() && $user->can('manage sites'); }
    public function update(User $user, Site $site): bool { return $this->view($user, $site) && $user->hasStaffAccess() && $user->can('manage sites'); }
    public function delete(User $user, Site $site): bool { return false; }
}
