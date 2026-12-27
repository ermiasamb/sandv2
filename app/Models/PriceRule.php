<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceRule extends OperationalModel
{
    protected $fillable = ['organization_id', 'client_id', 'service_type_id', 'category_id', 'basis', 'price', 'currency', 'tax_rate', 'valid_from', 'valid_to', 'is_active'];
    protected $casts = ['price' => 'decimal:2', 'tax_rate' => 'decimal:3', 'valid_from' => 'date', 'valid_to' => 'date', 'is_active' => 'boolean'];
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function serviceType(): BelongsTo { return $this->belongsTo(ServiceType::class); }
    public function category(): BelongsTo { return $this->belongsTo(AssetCategory::class, 'category_id'); }
}
