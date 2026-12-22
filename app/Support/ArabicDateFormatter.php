<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonInterface;

/** Formats dates the way the UI mock-ups show them: "2026 / 11 / 05" and "02:41 ص". */
final class ArabicDateFormatter
{
    public static function date(?CarbonInterface $value): ?string
    {
        return $value?->format('Y / m / d');
    }

    public static function time(?CarbonInterface $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value->format('h:i').' '.($value->format('A') === 'AM' ? 'ص' : 'م');
    }

    public static function relative(?CarbonInterface $value): ?string
    {
        return $value?->locale('ar')->diffForHumans();
    }
}
