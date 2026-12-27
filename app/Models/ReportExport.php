<?php
namespace App\Models;
class ReportExport extends OperationalModel
{
    protected $fillable = ['organization_id', 'client_id', 'requested_by', 'type', 'status', 'path', 'row_count', 'error'];
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): \Illuminate\Database\Eloquent\Builder
    {
        if (! $user->hasStaffAccess()) return $query->whereRaw('1 = 0');
        return $query->where('organization_id', $user->organization_id)->where('requested_by', $user->id)->when(! $user->can('view invoices'), fn ($q) => $q->where('type', '!=', 'billing'));
    }
}
