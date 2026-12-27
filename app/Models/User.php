<?php

namespace App\Models;

use App\Domain\Identity\Roles;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    use HasApiTokens, HasFactory, HasRoles, HasUuids, Notifiable;

    public function getFilamentAvatarUrl(): ?string
    {
        $words = preg_split('/\s+/u', trim($this->name)) ?: [];
        $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).(count($words) > 1 ? mb_substr($words[array_key_last($words)], 0, 1) : ''));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="4" fill="#17375b"/><text x="20" y="25" text-anchor="middle" font-family="sans-serif" font-size="14" font-weight="700" fill="#fff">'.e($initials ?: 'FS').'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    protected $fillable = ['organization_id', 'client_id', 'name', 'email', 'phone', 'password', 'locale', 'is_active'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean']; }

    public function uniqueIds(): array { return ['uuid']; }
    public function getRouteKeyName(): string { return 'uuid'; }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function sites(): BelongsToMany { return $this->belongsToMany(Site::class)->withPivot('responsibility')->withTimestamps(); }

    public function isStaff(): bool { return $this->hasAnyRole(Roles::STAFF); }
    public function isClient(): bool { return $this->hasAnyRole(Roles::CLIENT); }
    public function hasStaffAccess(): bool { return $this->is_active && $this->organization_id !== null && $this->client_id === null && $this->isStaff() && ! $this->isClient(); }
    public function hasClientAccess(): bool { return $this->is_active && $this->organization_id !== null && $this->client_id !== null && $this->isClient() && ! $this->isStaff(); }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->hasStaffAccess(),
            'portal' => $this->hasClientAccess(),
            default => false,
        };
    }
}
