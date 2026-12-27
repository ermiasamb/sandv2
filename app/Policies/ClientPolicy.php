<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $user): bool { return $user->hasStaffAccess() || $user->hasClientAccess(); }
    public function view(User $user, Client $client): bool { return $user->organization_id === $client->organization_id && ($user->hasStaffAccess() || ($user->hasClientAccess() && $user->client_id === $client->id)); }
    public function create(User $user): bool { return $user->hasStaffAccess() && $user->can('manage clients'); }
    public function update(User $user, Client $client): bool { return $this->view($user, $client) && $user->hasStaffAccess() && $user->can('manage clients'); }
    public function delete(User $user, Client $client): bool { return false; }
}
