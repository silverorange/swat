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
}
