<?php

namespace App\Domain\Identity;

final class Roles
{
    public const ADMIN = 'admin';
    public const DISPATCHER = 'dispatcher';
    public const SUPERVISOR = 'supervisor';
    public const TECHNICIAN = 'technician';
    public const FINANCE = 'finance';
    public const CLIENT_MANAGER = 'client_manager';
    public const OUTLET_USER = 'outlet_user';

    public const STAFF = [self::ADMIN, self::DISPATCHER, self::SUPERVISOR, self::TECHNICIAN, self::FINANCE];
    public const CLIENT = [self::CLIENT_MANAGER, self::OUTLET_USER];

    public const PERMISSIONS = [
        'view clients', 'manage clients', 'view sites', 'manage sites', 'view assets', 'manage assets',
        'view service requests', 'create service requests', 'view work orders', 'create work orders',
        'dispatch work orders', 'resolve conflicts', 'verify work orders', 'view invoices', 'manage billing',
        'view audit', 'manage users', 'manage settings',
    ];
}
