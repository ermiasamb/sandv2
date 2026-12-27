<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistAnswer extends OperationalModel
{
    protected $fillable = ['work_order_asset_id', 'checklist_item_id', 'checklist_template_id', 'value', 'answered_by', 'answered_at'];
    protected $casts = ['value' => 'array', 'answered_at' => 'datetime'];
    public function workOrderAsset(): BelongsTo { return $this->belongsTo(WorkOrderAsset::class); }
    public function item(): BelongsTo { return $this->belongsTo(ChecklistItem::class, 'checklist_item_id'); }
    public function template(): BelongsTo { return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id'); }
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): \Illuminate\Database\Eloquent\Builder { return $query->whereHas('workOrderAsset.workOrder', fn ($q) => $q->visibleTo($user)); }
}
