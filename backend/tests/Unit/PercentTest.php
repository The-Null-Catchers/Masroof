<?php

namespace Tests\Unit;

use App\Support\Percent;
use InvalidArgumentException;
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
            '120 percent' => [12000, 10000, 120.0],
            'large JOD amounts' => [999_999_999_999, 1_000_000_000_000, 99.9],
            'near PHP_INT_MAX' => [PHP_INT_MAX - 1, PHP_INT_MAX, 99.9],
        ];
    }

    #[DataProvider('floors')]
    public function test_floor_truncates_to_one_decimal(int $part, int $whole, float $expected): void
    {
        $this->assertSame($expected, Percent::floor($part, $whole));
    }

    public function test_floor_rejects_negative_part(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Percent::floor(-1, 1);
    }

    public function test_floor_rejects_zero_whole(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Percent::floor(0, 0);
    }

    public function test_floor_rejects_negative_whole(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Percent::floor(0, -1);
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

    public function test_reached_handles_large_amounts_without_overflow(): void
    {
        $halfMax = intdiv(PHP_INT_MAX, 2);

        $this->assertFalse(Percent::reached(PHP_INT_MAX - 1, PHP_INT_MAX, 100));
        $this->assertTrue(Percent::reached(PHP_INT_MAX, PHP_INT_MAX, 100));
        $this->assertTrue(Percent::reached(PHP_INT_MAX - 1, PHP_INT_MAX, 80));
        $this->assertTrue(Percent::reached(PHP_INT_MAX - 1, $halfMax, 200));
        $this->assertFalse(Percent::reached(PHP_INT_MAX - 2, $halfMax, 200));
    }

    public function test_reached_accepts_zero_threshold(): void
    {
        $this->assertTrue(Percent::reached(0, PHP_INT_MAX, 0));
    }

    public function test_reached_rejects_negative_part(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Percent::reached(-1, 1, 0);
    }

    public function test_reached_rejects_zero_whole(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Percent::reached(0, 0, 0);
    }

    public function test_reached_rejects_negative_whole(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Percent::reached(0, -1, 0);
    }

    public function test_reached_rejects_negative_threshold(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Percent::reached(0, 1, -1);
    }
}
