<?php
namespace App\Models;
class LegacyImport extends OperationalModel
{
    protected $fillable = ['organization_id', 'source', 'filename', 'status', 'dry_run', 'processed', 'imported', 'exceptions', 'duplicates', 'summary'];
    protected $casts = ['dry_run' => 'boolean', 'summary' => 'array'];
}
