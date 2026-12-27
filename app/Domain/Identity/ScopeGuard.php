<?php

namespace App\Domain\Identity;

use App\Domain\DomainException;
use App\Models\Asset;
use App\Models\Client;
use App\Models\Site;
use App\Models\User;

final class ScopeGuard
{
    public static function staff(User $actor, ?string $permission = null): void
    {
        if (! $actor->is_active || ! $actor->organization_id || ! $actor->hasStaffAccess() || ($permission && ! $actor->can($permission))) {
            throw new DomainException('You are not authorized to perform this action.', 403);
        }
    }

    public static function client(User $actor, Client $client): void
    {
        if (! $actor->is_active || $actor->organization_id !== $client->organization_id || (! $actor->hasStaffAccess() && (! $actor->hasClientAccess() || $actor->client_id !== $client->id))) {
            throw new DomainException('The client is outside your authorized scope.', 403);
        }
    }

    public static function site(User $actor, Site $site): void
    {
        self::client($actor, $site->client);
        if ($actor->hasRole(Roles::OUTLET_USER) && ! $actor->hasRole(Roles::CLIENT_MANAGER) && ! $actor->sites()->whereKey($site->id)->exists()) {
            throw new DomainException('The outlet is not assigned to your account.', 403);
        }
    }

    public static function asset(User $actor, Asset $asset, ?Site $site = null): void
    {
        if (! $actor->is_active || ! $actor->organization_id || (! $actor->hasStaffAccess() && ! $actor->hasClientAccess()) || $asset->organization_id !== $actor->organization_id || (! $actor->hasStaffAccess() && $asset->client_id !== $actor->client_id)) {
            throw new DomainException('The asset is outside your authorized scope.', 403);
        }
        if ($site && ($asset->client_id !== $site->client_id || ($asset->site_id && $asset->site_id !== $site->id))) {
            throw new DomainException('The asset does not belong to the selected outlet.', 422);
        }
        if ($actor->hasRole(Roles::OUTLET_USER) && ! $actor->hasRole(Roles::CLIENT_MANAGER) && (! $asset->site_id || ! $actor->sites()->whereKey($asset->site_id)->exists())) {
            throw new DomainException('The asset is outside your assigned outlets.', 403);
        }
    }
}
