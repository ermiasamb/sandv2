<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleBatch extends OperationalModel
{
    protected $fillable = ['organization_id', 'batch_number', 'mode', 'status', 'window_start', 'window_end', 'generator_version', 'started_by', 'completed_by', 'started_at', 'completed_at', 'counts', 'summary'];
    protected $casts = ['window_start' => 'date', 'window_end' => 'date', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'counts' => 'array', 'summary' => 'array'];
    public function items(): HasMany { return $this->hasMany(ScheduleBatchItem::class); }
    public function starter(): BelongsTo { return $this->belongsTo(User::class, 'started_by'); }
}
