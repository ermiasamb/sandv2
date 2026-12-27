<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleBatchItem extends OperationalModel
{
    protected $fillable = ['schedule_batch_id', 'service_plan_id', 'site_id', 'asset_id', 'due_date', 'generation_key', 'committed_key', 'result', 'work_order_id', 'matched_work_order_id', 'diagnostics'];
    protected $casts = ['due_date' => 'date', 'diagnostics' => 'array'];
    public function batch(): BelongsTo { return $this->belongsTo(ScheduleBatch::class, 'schedule_batch_id'); }
    public function plan(): BelongsTo { return $this->belongsTo(ServicePlan::class, 'service_plan_id'); }
    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
    public function workOrder(): BelongsTo { return $this->belongsTo(WorkOrder::class); }
    public function matchedWorkOrder(): BelongsTo { return $this->belongsTo(WorkOrder::class, 'matched_work_order_id'); }
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): \Illuminate\Database\Eloquent\Builder { return $query->whereHas('batch', fn ($q) => $q->visibleTo($user)); }
}
