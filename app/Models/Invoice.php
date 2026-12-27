<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends OperationalModel
{
    protected bool $clientScoped = true;
    protected $fillable = ['organization_id', 'client_id', 'number', 'subtotal', 'tax', 'total', 'currency', 'status', 'issued_at', 'closed_at', 'created_by'];
    protected $casts = ['subtotal' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2', 'issued_at' => 'datetime', 'closed_at' => 'datetime'];
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function charges(): HasMany { return $this->hasMany(Charge::class); }
}
