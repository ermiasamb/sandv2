<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderReason extends OperationalModel
{
    protected $fillable = ['work_order_id', 'reason_code_id', 'visit_id', 'type', 'notes'];
    public function workOrder(): BelongsTo { return $this->belongsTo(WorkOrder::class); }
    public function reasonCode(): BelongsTo { return $this->belongsTo(ReasonCode::class); }
}
