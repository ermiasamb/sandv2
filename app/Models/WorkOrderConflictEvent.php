<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderConflictEvent extends OperationalModel
{
    protected $fillable = ['work_order_conflict_id', 'actor_id', 'event', 'before', 'after', 'reason', 'occurred_at'];
    protected $casts = ['before' => 'array', 'after' => 'array', 'occurred_at' => 'datetime'];
    public function conflict(): BelongsTo { return $this->belongsTo(WorkOrderConflict::class, 'work_order_conflict_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
}
