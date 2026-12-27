<?php

namespace App\Models;

class ServiceType extends OperationalModel
{
    protected $fillable = ['organization_id', 'code', 'name', 'matching_group', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
}
