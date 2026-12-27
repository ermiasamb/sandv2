<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['name', 'timezone', 'settings', 'is_active'];
    protected $casts = ['settings' => 'array', 'is_active' => 'boolean'];

    public function uniqueIds(): array { return ['uuid']; }
    public function getRouteKeyName(): string { return 'uuid'; }
    public function clients(): HasMany { return $this->hasMany(Client::class); }
    public function users(): HasMany { return $this->hasMany(User::class); }
}
