<?php
namespace App\Models;
class ArchiveBatch extends OperationalModel
{
    protected $fillable = ['organization_id', 'batch_number', 'status', 'cutoff_date', 'selected_count', 'copied_count', 'verified_count', 'failed_count', 'manifest', 'started_at', 'completed_at'];
    protected $casts = ['cutoff_date' => 'date', 'manifest' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
}
