<?php

namespace App\Models;

use App\Domain\Identity\AccessScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['organization_id', 'client_id', 'area_id', 'parent_id', 'name', 'type', 'channel', 'external_code', 'tin', 'address', 'region', 'city', 'latitude', 'longitude', 'contact_name', 'contact_phone', 'status'];
    protected $casts = ['latitude' => 'decimal:7', 'longitude' => 'decimal:7'];

    public function uniqueIds(): array { return ['uuid']; }
    public function getRouteKeyName(): string { return 'uuid'; }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function area(): BelongsTo { return $this->belongsTo(ClientArea::class, 'area_id'); }
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function assets(): HasMany { return $this->hasMany(Asset::class); }
    public function users(): BelongsToMany { return $this->belongsToMany(User::class)->withPivot('responsibility')->withTimestamps(); }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return AccessScope::forSite($query, $user, 'id');
    }
}
