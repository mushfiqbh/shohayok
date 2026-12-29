<?php

namespace App\Enums;

enum Availability: string
{
    case Weekdays = 'weekdays';
    case Weekends = 'weekends';
    case Anytime = 'anytime';
    case EmergencyOnly = 'emergency_only';

    public function label(): string
    {
        return match ($this) {
            self::Weekdays => 'Weekdays',
            self::Weekends => 'Weekends',
            self::Anytime => 'Anytime',
            self::EmergencyOnly => 'Emergency only',
        };
    }
}
