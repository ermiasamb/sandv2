<?php

namespace App\Domain\Identity;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class AccessScope
{
    public static function forClient(Builder $query, User $user, string $clientColumn = 'client_id'): Builder
    {
        if ($user->hasStaffAccess()) {
            return $query->where('organization_id', $user->organization_id);
        }

        if ($user->hasClientAccess()) {
            return $query->where('organization_id', $user->organization_id)->where($clientColumn, $user->client_id);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function forSite(Builder $query, User $user, string $siteColumn = 'site_id'): Builder
    {
        $query = self::forClient($query, $user);

        if ($user->hasRole(Roles::OUTLET_USER) && ! $user->hasRole(Roles::CLIENT_MANAGER)) {
            $query->whereIn($siteColumn, $user->sites()->select('sites.id'));
        }

        return $query;
    }
}
