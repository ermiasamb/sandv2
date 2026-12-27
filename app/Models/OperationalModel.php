<?php

namespace App\Models;

use App\Domain\Identity\Roles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

abstract class OperationalModel extends Model
{
    use HasFactory, HasUuids;

    protected bool $clientScoped = false;
    protected bool $siteScoped = false;

    public function uniqueIds(): array { return ['uuid']; }
    public function getRouteKeyName(): string { return 'uuid'; }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->is_active || ! $user->organization_id || (! $user->hasStaffAccess() && ! $user->hasClientAccess())) {
            return $query->whereRaw('1 = 0');
        }

        $query->where($this->qualifyColumn('organization_id'), $user->organization_id);
        if ($this->clientScoped && $user->hasClientAccess()) $query->where($this->qualifyColumn('client_id'), $user->client_id);
        if ($this->siteScoped && $user->hasRole(Roles::OUTLET_USER) && ! $user->hasRole(Roles::CLIENT_MANAGER)) {
            $query->whereIn($this->qualifyColumn('site_id'), $user->sites()->select('sites.id'));
        }

        return $query;
    }
}
