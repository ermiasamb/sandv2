<?php

namespace App\Models;

use App\Domain\Identity\AccessScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = ['organization_id', 'client_id', 'site_id', 'category_id', 'model_id', 'asset_number', 'qr_code', 'name', 'serial_number', 'ownership', 'status', 'installed_at', 'warranty_until', 'attributes', 'duplicate_serial_review', 'is_critical', 'amc_active'];
    protected $casts = ['installed_at' => 'date', 'warranty_until' => 'date', 'attributes' => 'array', 'duplicate_serial_review' => 'boolean', 'is_critical' => 'boolean', 'amc_active' => 'boolean'];

    public function uniqueIds(): array { return ['uuid']; }
    public function getRouteKeyName(): string { return 'uuid'; }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
    public function category(): BelongsTo { return $this->belongsTo(AssetCategory::class); }
    public function model(): BelongsTo { return $this->belongsTo(AssetModel::class); }
    public function movements(): HasMany { return $this->hasMany(AssetMovement::class); }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return AccessScope::forSite($query, $user);
    }
}
