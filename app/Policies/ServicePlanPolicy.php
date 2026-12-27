<?php
namespace App\Policies;
use App\Models\User;
class ServicePlanPolicy extends SetupPolicy { public function create(User $user): bool { return $user->hasStaffAccess() && $user->can('dispatch work orders'); } }
