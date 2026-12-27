<?php

namespace App\Policies;

use App\Domain\Identity\Roles;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool { return ($user->hasStaffAccess() && $user->can('view invoices')) || ($user->hasClientAccess() && $user->hasRole(Roles::CLIENT_MANAGER)); }
    public function view(User $user, Invoice $invoice): bool { return $this->viewAny($user) && Invoice::whereKey($invoice->id)->visibleTo($user)->exists(); }
    public function create(User $user): bool { return $user->hasStaffAccess() && $user->can('manage billing'); }
    public function update(User $user, Invoice $invoice): bool { return $this->view($user, $invoice) && $user->hasStaffAccess() && $user->can('manage billing'); }
    public function delete(User $user, Invoice $invoice): bool { return false; }
}
