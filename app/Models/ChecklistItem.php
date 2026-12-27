<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistItem extends OperationalModel
{
    protected $fillable = ['checklist_template_id', 'label', 'input_type', 'required', 'validation_rules', 'sort_order'];
    protected $casts = ['required' => 'boolean', 'validation_rules' => 'array'];
    public function getLabelAttribute($value): ?string { if (! is_string($value)) return $value; $decoded = json_decode($value, true); if (is_array($decoded)) return $decoded['en'] ?? (array_values($decoded)[0] ?? null); return is_string($decoded) ? $decoded : $value; }
    public function setLabelAttribute($value): void { $this->attributes['label'] = is_array($value) ? json_encode($value, JSON_THROW_ON_ERROR) : json_encode(['en' => $value], JSON_THROW_ON_ERROR); }
    public function template(): BelongsTo { return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id'); }
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): \Illuminate\Database\Eloquent\Builder { return $query->whereHas('template', fn ($q) => $q->visibleTo($user)); }
}
