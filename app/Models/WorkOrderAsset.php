<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrderAsset extends OperationalModel
{
    protected $fillable = ['work_order_id', 'asset_id', 'checklist_template_id', 'result', 'notes'];
    public function workOrder(): BelongsTo { return $this->belongsTo(WorkOrder::class); }
    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function checklistTemplate(): BelongsTo { return $this->belongsTo(ChecklistTemplate::class); }
    public function answers(): HasMany { return $this->hasMany(ChecklistAnswer::class); }
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): \Illuminate\Database\Eloquent\Builder { return $query->whereHas('workOrder', fn ($q) => $q->visibleTo($user)); }
}
