<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetModel extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['organization_id', 'category_id', 'brand', 'name'];

    public function uniqueIds(): array { return ['uuid']; }
    public function getRouteKeyName(): string { return 'uuid'; }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function category(): BelongsTo { return $this->belongsTo(AssetCategory::class, 'category_id'); }
    public function scopeVisibleTo(Builder $query, User $user): Builder { return $query->where('organization_id', $user->organization_id); }
}
