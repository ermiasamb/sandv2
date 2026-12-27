<?php
namespace App\Models;
class ArchiveRecord extends OperationalModel
{
    protected $fillable = ['archive_batch_id', 'work_order_id', 'work_order_uuid', 'payload', 'checksum', 'verified_at'];
    protected $casts = ['payload' => 'array', 'verified_at' => 'datetime'];
    protected static function booted(): void { static::updating(fn () => false); static::deleting(fn () => false); }
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): \Illuminate\Database\Eloquent\Builder { return $query->whereHas('batch', fn ($q) => $q->visibleTo($user)); }
    public function batch() { return $this->belongsTo(ArchiveBatch::class, 'archive_batch_id'); }
}
