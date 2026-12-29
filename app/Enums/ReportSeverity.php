<?php

namespace App\Enums;

enum ReportSeverity: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    /** Hex colour used on the map and in badges. */
    public function colour(): string
    {
        return match ($this) {
            self::Low => '#15803D',
            self::Medium => '#D97706',
            self::High => '#B91C1C',
        };
    }
}
