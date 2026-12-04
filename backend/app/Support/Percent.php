<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Progress percentages computed from integer minor units.
 *
 * Values are truncated (never rounded up) so a budget or goal at 99.96% is
 * reported as 99.9%, not 100%. Threshold decisions must not use these display
 * values; compare the integer amounts with reached() instead.
 */
final class Percent
{
    /** $part / $whole * 100, truncated to one decimal. */
    public static function floor(int $part, int $whole): float
    {
        if ($part < 0) {
            throw new InvalidArgumentException('$part must be non-negative.');
        }

        if ($whole <= 0) {
            throw new InvalidArgumentException('$whole must be greater than zero.');
        }

        $wholePercent = intdiv($part, $whole);
        $remainder = $part % $whole;

        $low = 0;
        $high = 999;

        while ($low < $high) {
            $candidate = intdiv($low + $high + 1, 2);

            if (self::compareFractions($remainder, $whole, $candidate, 1000) >= 0) {
                $low = $candidate;
            } else {
                $high = $candidate - 1;
            }
        }

        return ((float) $wholePercent * 100.0) + ($low / 10.0);
    }

    /** Exact check that $part is at least $threshold percent of $whole. */
    public static function reached(int $part, int $whole, int $threshold): bool
    {
        if ($part < 0) {
            throw new InvalidArgumentException('$part must be non-negative.');
        }

        if ($whole <= 0) {
            throw new InvalidArgumentException('$whole must be greater than zero.');
        }

        if ($threshold < 0) {
            throw new InvalidArgumentException('$threshold must be non-negative.');
        }

        return self::compareFractions($part, $whole, $threshold, 100) >= 0;
    }

    /**
     * Compare two non-negative fractions without cross-multiplication.
     * Continued-fraction quotients use integer division and remainders only.
     * Taking reciprocals reverses the comparison, so the direction alternates.
     */
    private static function compareFractions(
        int $leftNumerator,
        int $leftDenominator,
        int $rightNumerator,
        int $rightDenominator,
    ): int {
        $direction = 1;

        while (true) {
            $leftQuotient = intdiv($leftNumerator, $leftDenominator);
            $rightQuotient = intdiv($rightNumerator, $rightDenominator);

            if ($leftQuotient !== $rightQuotient) {
                return $direction * ($leftQuotient <=> $rightQuotient);
            }

            $leftRemainder = $leftNumerator % $leftDenominator;
            $rightRemainder = $rightNumerator % $rightDenominator;

            if ($leftRemainder === 0 || $rightRemainder === 0) {
                if ($leftRemainder === $rightRemainder) {
                    return 0;
                }

                return $direction * ($leftRemainder === 0 ? -1 : 1);
            }

            [$leftNumerator, $leftDenominator] = [$leftDenominator, $leftRemainder];
            [$rightNumerator, $rightDenominator] = [$rightDenominator, $rightRemainder];
            $direction = -$direction;
        }
    }
}
