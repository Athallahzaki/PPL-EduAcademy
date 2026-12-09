<?php

namespace App\Enums;

enum EventRegistrationStatus: string
{
    case Registered = 'registered';
    case Attended = 'attended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Confirmed',
            self::Attended => 'Attended',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Registered => 'green',
            self::Attended => 'indigo',
            self::Cancelled => 'gray',
        };
    }
}
