<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class AuditEvent extends Model
{
    use HasUuids;
    public $timestamps = false;
    protected $fillable = ['organization_id', 'actor_id', 'event', 'auditable_type', 'auditable_id', 'channel', 'correlation_id', 'before', 'after', 'reason', 'created_at'];
    protected $casts = ['before' => 'array', 'after' => 'array', 'created_at' => 'datetime'];
    public function uniqueIds(): array { return ['uuid']; }
    public function getRouteKeyName(): string { return 'uuid'; }
    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
}
