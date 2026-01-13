<?php

namespace App\Enums;

enum ProvisioningStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * @return array<self>
     */
    public static function active(): array
    {
        return [self::Pending, self::Running];
    }
}
