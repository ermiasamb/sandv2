<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMovement extends OperationalModel
{
    protected $fillable = ['organization_id', 'asset_id', 'from_site_id', 'to_site_id', 'work_order_id', 'actor_id', 'moved_at', 'reason'];
    protected $casts = ['moved_at' => 'datetime'];
    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function fromSite(): BelongsTo { return $this->belongsTo(Site::class, 'from_site_id'); }
    public function toSite(): BelongsTo { return $this->belongsTo(Site::class, 'to_site_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
    public function workOrder(): BelongsTo { return $this->belongsTo(WorkOrder::class); }
}
