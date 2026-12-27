<?php

namespace App\Policies;

use App\Domain\Identity\Roles;
use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    public function viewAny(User $user): bool { return $user->hasStaffAccess() || $user->hasClientAccess(); }
    public function view(User $user, Asset $asset): bool
    {
        if (! $user->is_active || $user->organization_id !== $asset->organization_id) return false;
        if ($user->hasStaffAccess()) return true;
        if (! $user->hasClientAccess() || $user->client_id !== $asset->client_id) return false;
        return $user->hasRole(Roles::CLIENT_MANAGER) || ($asset->site_id && $user->sites()->whereKey($asset->site_id)->exists());
    }
    public function create(User $user): bool { return $user->hasStaffAccess() && $user->can('manage assets'); }
    public function update(User $user, Asset $asset): bool { return $this->view($user, $asset) && $user->hasStaffAccess() && $user->can('manage assets'); }
    public function delete(User $user, Asset $asset): bool { return false; }
}
