<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class WorkOrder extends OperationalModel
{
    protected bool $clientScoped = true;
    protected bool $siteScoped = true;
    protected $fillable = ['organization_id', 'client_id', 'site_id', 'service_type_id', 'service_request_id', 'service_plan_id', 'schedule_batch_id', 'number', 'origin', 'source_channel', 'priority', 'status', 'conflict_state', 'dispatch_hold', 'hold_reason', 'description', 'internal_notes', 'due_date', 'scheduled_start', 'scheduled_end', 'completed_at', 'verified_at', 'verified_by', 'created_by', 'billing_status'];
    protected $casts = ['dispatch_hold' => 'boolean', 'due_date' => 'date', 'scheduled_start' => 'datetime', 'scheduled_end' => 'datetime', 'completed_at' => 'datetime', 'verified_at' => 'datetime'];
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
    public function serviceType(): BelongsTo { return $this->belongsTo(ServiceType::class); }
    public function request(): BelongsTo { return $this->belongsTo(ServiceRequest::class, 'service_request_id'); }
    public function plan(): BelongsTo { return $this->belongsTo(ServicePlan::class, 'service_plan_id'); }
    public function batch(): BelongsTo { return $this->belongsTo(ScheduleBatch::class, 'schedule_batch_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }
    public function assets(): BelongsToMany { return $this->belongsToMany(Asset::class, 'work_order_assets')->withPivot(['id', 'uuid', 'checklist_template_id', 'result', 'notes'])->withTimestamps(); }
    public function workOrderAssets(): HasMany { return $this->hasMany(WorkOrderAsset::class); }
    public function assignments(): HasMany { return $this->hasMany(WorkOrderAssignment::class); }
    public function visits(): HasMany { return $this->hasMany(Visit::class); }
    public function reasons(): HasMany { return $this->hasMany(WorkOrderReason::class); }
    public function histories(): HasMany { return $this->hasMany(StatusHistory::class)->orderBy('changed_at'); }
    public function conflicts(): HasMany { return $this->hasMany(WorkOrderConflict::class, 'primary_work_order_id'); }
    public function secondaryConflicts(): HasMany { return $this->hasMany(WorkOrderConflict::class, 'secondary_work_order_id'); }
    public function charges(): HasMany { return $this->hasMany(Charge::class); }
    public function attachments(): \Illuminate\Database\Eloquent\Relations\MorphMany { return $this->morphMany(Attachment::class, 'attachable'); }
}
