<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReasonCode extends OperationalModel
{
    protected $fillable = ['organization_id', 'service_type_id', 'type', 'label', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
    public function serviceType(): BelongsTo { return $this->belongsTo(ServiceType::class); }
}
