<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversMethod(SwatNumber::class, 'roundToEven')]
#[CoversMethod(SwatNumber::class, 'roundUp')]
class SwatNumberTest extends TestCase
{
    #[Test]
    #[DataProvider('roundToEvenProvider')]
    public function roundToEvenRoundsHalfToEven(
        float|int $value,
        int $digits,
        float|int $expected,
    ): void {
        $this->assertEqualsWithDelta(
            $expected,
            SwatNumber::roundToEven($value, $digits),
            1e-9,
        );
    }

    /**
     * Ties use exactly representable binary fractions so the tests do not
     * depend on floating-point representation error.
     *
     * @return array<string, array{float|int, int, float|int}>
     */
    public static function roundToEvenProvider(): array
    {
        return [
            'tie rounds down to even'  => [0.125, 2, 0.12],
            'tie rounds up to even'    => [0.375, 2, 0.38],
            'tie 0.625'                => [0.625, 2, 0.62],
            'tie 0.875'                => [0.875, 2, 0.88],
            'negative tie to even'     => [-0.125, 2, -0.12],
            'negative tie to odd'      => [-0.375, 2, -0.38],
            'whole number tie, even'   => [2.5, 0, 2],
            'whole number tie, odd'    => [3.5, 0, 4],
            'negative whole tie, even' => [-2.5, 0, -2],
            'negative whole tie, odd'  => [-3.5, 0, -4],
            'not a tie, next digit 5'  => [1.28652, 3, 1.287],
            'not a tie, negative'      => [-5.75522, 2, -5.76],
            'not a tie, whole number'  => [501.512, 0, 502],
            'rounds down below half'   => [1.234, 2, 1.23],
            'rounds up above half'     => [1.239, 2, 1.24],
            'already rounded'          => [1.25, 2, 1.25],
            'zero'                     => [0, 2, 0],
            'zero digits'              => [1234.4, 0, 1234],
            'negative digits'          => [1250, -2, 1200],
        ];
    }

    #[Test]
    #[DataProvider('roundUpProvider')]
    public function roundUpRoundsTowardPositiveInfinity(
        float|int $value,
        int $digits,
        float|int $expected,
    ): void {
        $this->assertEqualsWithDelta(
            $expected,
            SwatNumber::roundUp($value, $digits),
            1e-9,
        );
    }

    /**
     * @return array<string, array{float|int, int, float|int}>
     */
    public static function roundUpProvider(): array
    {
        return [
            'any excess rounds up'        => [1.0001, 2, 1.01],
            'whole number'                => [1.2, 0, 2],
            'negative rounds toward zero' => [-1.5, 0, -1],
            'negative fraction'           => [-1.25, 1, -1.2],
            'exact value unchanged'       => [1.25, 2, 1.25],
            'integer unchanged'           => [5, 2, 5],
            'zero'                        => [0, 2, 0],
            'tiny excess still rounds up' => [1.0000001, 2, 1.01],
            'negative digits'             => [1201, -2, 1300],
            'overshoot: 0.07'             => [0.07, 2, 0.07],
            'overshoot: 32.124'           => [32.124, 3, 32.124],
            'overshoot: 8.117'            => [8.117, 3, 8.117],
            'overshoot: negative'         => [-285.46, 2, -285.46],
            'overshoot: -1.503'           => [-1.503, 4, -1.503],
        ];
    }

    #[Test]
    public function roundUpLeavesValuesWithEnoughDigitsUnchanged(): void
    {
        foreach (range(0, 1000) as $cents) {
            $value = $cents / 100;

            $this->assertEqualsWithDelta(
                $value,
                SwatNumber::roundUp($value, 2),
                1e-9,
                "roundUp({$value}, 2) should not change the value",
            );
        }
    }
}
