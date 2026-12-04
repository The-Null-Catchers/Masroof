<?php

namespace Tests\Unit;

use App\Support\Percent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PercentTest extends TestCase
{
    /** @return array<string, array{int, int, float}> */
    public static function floors(): array
    {
        return [
            'zero' => [0, 10000, 0.0],
            'exact' => [7200, 10000, 72.0],
            'never rounds up to 100' => [9996, 10000, 99.9],
            'never rounds up to 80' => [7996, 10000, 79.9],
            'one third' => [1, 3, 33.3],
            'exactly 100' => [10000, 10000, 100.0],
            'over budget' => [11000, 10000, 110.0],
            'large JOD amounts' => [999_999_999_999, 1_000_000_000_000, 99.9],
        ];
    }

    #[DataProvider('floors')]
    public function test_floor_truncates_to_one_decimal(int $part, int $whole, float $expected): void
    {
        $this->assertSame($expected, Percent::floor($part, $whole));
    }

    public function test_reached_compares_exact_amounts(): void
    {
        $this->assertFalse(Percent::reached(9999, 10000, 100));
        $this->assertTrue(Percent::reached(10000, 10000, 100));
        $this->assertFalse(Percent::reached(7999, 10000, 80));
        $this->assertTrue(Percent::reached(8000, 10000, 80));
        // 1 of 3 minor units is 33.33…%: reaches 33 but not 34.
        $this->assertTrue(Percent::reached(1, 3, 33));
        $this->assertFalse(Percent::reached(1, 3, 34));
    }
}
