<?php

namespace App\Support;

/**
 * Bangladeshi mobile numbers: 01[3-9] followed by 8 digits.
 * Accepts 01XXXXXXXXX, +8801XXXXXXXXX and 8801XXXXXXXXX, and stores 01XXXXXXXXX.
 */
class BangladeshPhone
{
    public const PATTERN = '/^(?:\+?880|0)?(1[3-9]\d{8})$/';

    public static function isValid(string $value): bool
    {
        return (bool) preg_match(self::PATTERN, self::cleanSpaces($value));
    }

    public static function normalize(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (preg_match(self::PATTERN, self::cleanSpaces($value), $matches)) {
            return '0'.$matches[1];
        }

        return null;
    }

    private static function cleanSpaces(string $value): string
    {
        return preg_replace('/[\s\-]/', '', trim($value));
    }
}
