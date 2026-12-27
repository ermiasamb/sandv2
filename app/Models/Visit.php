<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Visit extends OperationalModel
{
    protected $fillable = ['work_order_id', 'checked_in_at', 'checked_out_at', 'latitude', 'longitude', 'outcome', 'signer_name', 'notes', 'created_by'];
    protected $casts = ['checked_in_at' => 'datetime', 'checked_out_at' => 'datetime', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    public function workOrder(): BelongsTo { return $this->belongsTo(WorkOrder::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function technicians(): BelongsToMany { return $this->belongsToMany(User::class, 'visit_technician')->withTimestamps(); }
    public function attachments(): MorphMany { return $this->morphMany(Attachment::class, 'attachable'); }
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): \Illuminate\Database\Eloquent\Builder { return $query->whereHas('workOrder', fn ($q) => $q->visibleTo($user)); }
}
