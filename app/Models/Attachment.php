<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Attachment extends OperationalModel
{
    protected $fillable = ['organization_id', 'attachable_type', 'attachable_id', 'kind', 'disk', 'path', 'original_name', 'mime', 'size', 'checksum', 'uploaded_by', 'taken_at', 'processed_at'];
    protected $casts = ['taken_at' => 'datetime', 'processed_at' => 'datetime'];
    public function attachable(): MorphTo { return $this->morphTo(); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
