<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderAssignment extends OperationalModel
{
    protected $fillable = ['work_order_id', 'technician_id', 'assigned_by', 'assigned_at', 'starts_at', 'ends_at', 'status'];
    protected $casts = ['assigned_at' => 'datetime', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    public function workOrder(): BelongsTo { return $this->belongsTo(WorkOrder::class); }
    public function technician(): BelongsTo { return $this->belongsTo(User::class, 'technician_id'); }
    public function assigner(): BelongsTo { return $this->belongsTo(User::class, 'assigned_by'); }
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): \Illuminate\Database\Eloquent\Builder { return $query->whereHas('workOrder', fn ($q) => $q->visibleTo($user)); }
}
