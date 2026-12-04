<?php

namespace App\Support;

/**
 * Progress percentages computed from integer minor units.
 *
 * Values are truncated (never rounded up) so a budget or goal at 99.96% is
 * reported as 99.9%, not 100%. Threshold decisions must not use these display
 * values; compare the integer amounts with reached() instead.
 */
final class Percent
{
    /** $part / $whole × 100, truncated to one decimal. $whole must be positive. */
    public static function floor(int $part, int $whole): float
    {
        return intdiv($part * 1000, $whole) / 10;
    }

    /** Exact check that $part is at least $threshold percent of $whole. */
    public static function reached(int $part, int $whole, int $threshold): bool
    {
        return $part * 100 >= $threshold * $whole;
    }
}
