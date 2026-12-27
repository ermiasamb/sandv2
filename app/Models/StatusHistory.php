<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusHistory extends OperationalModel
{
    protected $fillable = ['work_order_id', 'from_status', 'to_status', 'actor_id', 'source', 'reason', 'changed_at'];
    protected $casts = ['changed_at' => 'datetime'];
    public function workOrder(): BelongsTo { return $this->belongsTo(WorkOrder::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): \Illuminate\Database\Eloquent\Builder { return $query->whereHas('workOrder', fn ($q) => $q->visibleTo($user)); }
}
