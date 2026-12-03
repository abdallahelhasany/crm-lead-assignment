<?php

namespace App\Enums;

enum AssignmentType: string
{
    case Auto = 'auto';
    case Manual = 'manual';
    case SlaEscalation = 'sla_escalation';
    case ReturnedToQueue = 'returned_to_queue';

    public function label(): string
    {
        return match ($this) {
            self::Auto => 'Automatic',
            self::Manual => 'Manual',
            self::SlaEscalation => 'SLA escalation',
            self::ReturnedToQueue => 'Returned to queue',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Auto => 'brand',
            self::Manual => 'sky',
            self::SlaEscalation => 'danger',
            self::ReturnedToQueue => 'warn',
        };
    }
}
