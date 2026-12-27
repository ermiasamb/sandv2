<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaRule extends OperationalModel
{
    protected $fillable = ['organization_id', 'client_id', 'service_type_id', 'priority', 'response_minutes', 'resolution_minutes', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function serviceType(): BelongsTo { return $this->belongsTo(ServiceType::class); }
}
