<?php

namespace App\Models;

use App\Domain\Identity\AccessScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['organization_id', 'name', 'industry', 'tin', 'status', 'external_code', 'settings'];
    protected $casts = ['settings' => 'array'];

    public function uniqueIds(): array { return ['uuid']; }
    public function getRouteKeyName(): string { return 'uuid'; }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function areas(): HasMany { return $this->hasMany(ClientArea::class); }
    public function sites(): HasMany { return $this->hasMany(Site::class); }
    public function assets(): HasMany { return $this->hasMany(Asset::class); }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return AccessScope::forClient($query, $user, 'id');
    }
}
