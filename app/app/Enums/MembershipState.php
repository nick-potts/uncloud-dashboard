<?php

namespace App\Enums;

enum MembershipState: string
{
    case Unknown = 'unknown';
    case Up = 'up';
    case Suspect = 'suspect';
    case Down = 'down';

    public static function fromProtobuf(int $value): self
    {
        return match ($value) {
            0 => self::Unknown,
            1 => self::Up,
            2 => self::Suspect,
            3 => self::Down,
            default => self::Unknown,
        };
    }
}
