<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkOrder;

class WorkOrderPolicy
{
    public function viewAny(User $user): bool { return $user->hasStaffAccess() || $user->hasClientAccess(); }
    public function view(User $user, WorkOrder $order): bool { return WorkOrder::whereKey($order->id)->visibleTo($user)->exists(); }
    public function create(User $user): bool { return $user->hasStaffAccess() && $user->can('create work orders'); }
    public function update(User $user, WorkOrder $order): bool { return $this->view($user, $order) && $user->hasStaffAccess() && $user->can('dispatch work orders'); }
    public function delete(User $user, WorkOrder $order): bool { return false; }
    public function dispatch(User $user, WorkOrder $order): bool { return $this->update($user, $order) && ! $order->dispatch_hold; }
    public function verify(User $user, WorkOrder $order): bool { return $this->view($user, $order) && $user->hasStaffAccess() && $user->can('verify work orders'); }
}
