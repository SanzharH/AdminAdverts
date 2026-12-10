<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Даты хранятся в UTC, а показываются в поясе из config('app.display_timezone').
 */
class LocalDate
{
    public static function format(?CarbonInterface $date, string $format = 'd.m.Y H:i'): string
    {
        if ($date === null) {
            return '';
        }

        return $date->copy()->setTimezone(self::timezone())->format($format);
    }

    public static function timezone(): string
    {
        return config('app.display_timezone');
    }
}
