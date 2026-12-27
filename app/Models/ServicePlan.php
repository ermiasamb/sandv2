<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServicePlan extends OperationalModel
{
    protected bool $clientScoped = true;
    protected bool $siteScoped = true;
    protected $fillable = ['organization_id', 'client_id', 'site_id', 'asset_id', 'service_type_id', 'name', 'interval_count', 'interval_unit', 'next_due_date', 'generation_lead_days', 'matching_window_days', 'is_active'];
    protected $casts = ['next_due_date' => 'date', 'interval_count' => 'integer', 'generation_lead_days' => 'integer', 'matching_window_days' => 'integer', 'is_active' => 'boolean'];
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function serviceType(): BelongsTo { return $this->belongsTo(ServiceType::class); }
    public function items(): HasMany { return $this->hasMany(ScheduleBatchItem::class); }
}
