<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientArea extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['organization_id', 'client_id', 'parent_id', 'name', 'level', 'external_code'];

    public function uniqueIds(): array { return ['uuid']; }
    public function getRouteKeyName(): string { return 'uuid'; }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function scopeVisibleTo(Builder $query, User $user): Builder { return $query->where('organization_id', $user->organization_id)->when(! $user->hasStaffAccess(), fn (Builder $q) => $q->where('client_id', $user->client_id)); }
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(self::class, 'parent_id'); }
    public function sites(): HasMany { return $this->hasMany(Site::class, 'area_id'); }
}
