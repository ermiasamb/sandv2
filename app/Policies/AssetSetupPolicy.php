<?php
namespace App\Policies;
use App\Models\User;
class AssetSetupPolicy extends SetupPolicy { public function create(User $user): bool { return $user->hasStaffAccess() && $user->can('manage assets'); } }
