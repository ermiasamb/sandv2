<?php
namespace App\Policies;
use App\Models\AssetCategory;
use App\Models\AssetModel;
use App\Models\ClientArea;
use App\Models\PriceRule;
use App\Models\ServicePlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
class SetupPolicy
{
    public function viewAny(User $user): bool { return $user->hasStaffAccess(); }
    public function view(User $user, Model $record): bool { return $user->hasStaffAccess() && $record->organization_id === $user->organization_id; }
    public function create(User $user): bool { return $user->hasStaffAccess() && $user->can('manage settings'); }
    public function update(User $user, Model $record): bool
    {
        if (! $this->view($user, $record)) return false;
        return match (true) { $record instanceof AssetCategory, $record instanceof AssetModel => $user->can('manage assets'), $record instanceof ClientArea => $user->can('manage clients'), $record instanceof ServicePlan => $user->can('dispatch work orders'), $record instanceof PriceRule => $user->can('manage billing'), default => $user->can('manage settings') };
    }
    public function delete(User $user, Model $record): bool { return false; }
}
