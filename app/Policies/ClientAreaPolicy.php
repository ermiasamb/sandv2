<?php
namespace App\Policies;
use App\Models\User;
class ClientAreaPolicy extends SetupPolicy { public function create(User $user): bool { return $user->hasStaffAccess() && $user->can('manage clients'); } }
