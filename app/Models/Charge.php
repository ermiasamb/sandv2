<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Charge extends OperationalModel
{
    protected bool $clientScoped = true;
    protected $fillable = ['organization_id', 'client_id', 'work_order_id', 'visit_id', 'price_rule_id', 'invoice_id', 'description', 'quantity', 'unit_price', 'tax_rate', 'tax', 'amount', 'currency', 'price_snapshot', 'status'];
    protected $casts = ['price_snapshot' => 'array', 'unit_price' => 'decimal:2', 'tax_rate' => 'decimal:3', 'tax' => 'decimal:2', 'amount' => 'decimal:2'];
    public function workOrder(): BelongsTo { return $this->belongsTo(WorkOrder::class); }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function rule(): BelongsTo { return $this->belongsTo(PriceRule::class, 'price_rule_id'); }
}
