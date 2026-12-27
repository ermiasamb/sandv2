<?php

namespace App\Domain\Service\WorkOrders;

use App\Domain\DomainException;

final class WorkOrderState
{
    public const ACTIVE = ['new', 'scheduled', 'assigned', 'in_progress', 'on_hold'];
    public const TERMINAL = ['verified', 'billed', 'cancelled'];
    public const TRANSITIONS = [
        'new' => ['scheduled', 'assigned', 'on_hold', 'cancelled'],
        'scheduled' => ['assigned', 'on_hold', 'cancelled'],
        'assigned' => ['in_progress', 'on_hold', 'cancelled'],
        'in_progress' => ['completed', 'on_hold', 'cancelled'],
        'on_hold' => ['new', 'scheduled', 'assigned', 'in_progress', 'cancelled'],
        'completed' => ['verified', 'in_progress', 'cancelled'],
        'verified' => ['billed'],
        'billed' => [],
        'cancelled' => [],
    ];

    public static function assert(string $from, string $to): void
    {
        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) throw new DomainException("Cannot change work order from {$from} to {$to}.", 409);
    }
}
