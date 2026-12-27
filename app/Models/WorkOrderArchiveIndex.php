<?php
namespace App\Models;
class WorkOrderArchiveIndex extends OperationalModel
{
    protected $table = 'work_order_archive_index'; protected bool $clientScoped = true; protected bool $siteScoped = true;
    protected $fillable = ['organization_id', 'client_id', 'site_id', 'work_order_uuid', 'work_order_number', 'service_date', 'locator', 'archived_at'];
    protected $casts = ['service_date' => 'date', 'archived_at' => 'datetime'];
}
