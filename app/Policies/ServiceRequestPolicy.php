<?php

namespace App\Policies;

use App\Models\ServiceRequest;
use App\Models\User;

class ServiceRequestPolicy
{
    public function viewAny(User $user): bool { return $user->hasStaffAccess() || $user->hasClientAccess(); }
    public function view(User $user, ServiceRequest $request): bool { return ServiceRequest::whereKey($request->id)->visibleTo($user)->exists(); }
    public function create(User $user): bool { return $user->hasClientAccess() || ($user->hasStaffAccess() && $user->can('create service requests')); }
    public function update(User $user, ServiceRequest $request): bool { return $this->view($user, $request) && ($user->hasStaffAccess() && $user->can('create service requests') || $user->id === $request->reporter_id && $request->status === 'new'); }
    public function delete(User $user, ServiceRequest $request): bool { return false; }
}
