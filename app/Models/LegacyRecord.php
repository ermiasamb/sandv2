<?php
namespace App\Models;
class LegacyRecord extends OperationalModel
{
    protected $fillable = ['organization_id', 'legacy_import_id', 'source', 'legacy_id', 'checksum', 'payload', 'status', 'target_type', 'target_id', 'exception_code', 'message'];
    protected $casts = ['payload' => 'array'];
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): \Illuminate\Database\Eloquent\Builder { return $query->whereHas('import', fn ($q) => $q->visibleTo($user)); }
    public function import() { return $this->belongsTo(LegacyImport::class, 'legacy_import_id'); }
}
