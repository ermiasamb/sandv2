<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceRequest extends OperationalModel
{
    protected bool $clientScoped = true;
    protected bool $siteScoped = true;
    protected $fillable = ['organization_id', 'client_id', 'site_id', 'asset_id', 'reporter_id', 'service_type_id', 'request_number', 'subject', 'description', 'priority', 'status', 'source_channel', 'closed_at'];
    protected $casts = ['closed_at' => 'datetime'];
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reporter_id'); }
    public function serviceType(): BelongsTo { return $this->belongsTo(ServiceType::class); }
    public function workOrder(): HasOne { return $this->hasOne(WorkOrder::class); }
}
