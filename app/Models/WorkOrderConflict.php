<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrderConflict extends OperationalModel
{
    protected $fillable = ['organization_id', 'type', 'status', 'open_key', 'primary_work_order_id', 'secondary_work_order_id', 'service_plan_id', 'schedule_batch_id', 'details', 'detected_at', 'resolved_by', 'resolved_at', 'resolution', 'reason'];
    protected $casts = ['details' => 'array', 'detected_at' => 'datetime', 'resolved_at' => 'datetime'];
    public function primary(): BelongsTo { return $this->belongsTo(WorkOrder::class, 'primary_work_order_id'); }
    public function secondary(): BelongsTo { return $this->belongsTo(WorkOrder::class, 'secondary_work_order_id'); }
    public function plan(): BelongsTo { return $this->belongsTo(ServicePlan::class, 'service_plan_id'); }
    public function batch(): BelongsTo { return $this->belongsTo(ScheduleBatch::class, 'schedule_batch_id'); }
    public function events(): HasMany { return $this->hasMany(WorkOrderConflictEvent::class)->orderBy('occurred_at'); }
}
