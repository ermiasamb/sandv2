<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetCategory extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['organization_id', 'name', 'attribute_schema', 'status'];
    protected $casts = ['attribute_schema' => 'array'];

    public function uniqueIds(): array { return ['uuid']; }
    public function getRouteKeyName(): string { return 'uuid'; }
    public function organization(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Organization::class); }
    public function models(): HasMany { return $this->hasMany(AssetModel::class, 'category_id'); }
    public function scopeVisibleTo(Builder $query, User $user): Builder { return $query->where('organization_id', $user->organization_id); }
}
