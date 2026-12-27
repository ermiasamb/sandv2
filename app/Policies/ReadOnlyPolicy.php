<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ReadOnlyPolicy
{
    public function viewAny(User $user): bool { return $user->hasStaffAccess(); }
    public function view(User $user, Model $record): bool { return $user->hasStaffAccess() && $record->organization_id === $user->organization_id; }
    public function create(User $user): bool { return false; }
    public function update(User $user, Model $record): bool { return false; }
    public function delete(User $user, Model $record): bool { return false; }
}
