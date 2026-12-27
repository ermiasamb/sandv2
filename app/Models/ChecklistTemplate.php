<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChecklistTemplate extends OperationalModel
{
    protected $fillable = ['organization_id', 'service_type_id', 'category_id', 'client_id', 'family_key', 'name', 'version', 'is_active', 'locked_at'];
    protected $casts = ['is_active' => 'boolean', 'locked_at' => 'datetime'];
    public function serviceType(): BelongsTo { return $this->belongsTo(ServiceType::class); }
    public function category(): BelongsTo { return $this->belongsTo(AssetCategory::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function items(): HasMany { return $this->hasMany(ChecklistItem::class)->orderBy('sort_order'); }
}
