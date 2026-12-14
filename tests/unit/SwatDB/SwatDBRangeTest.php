<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SwatDBRange::class)]
class SwatDBRangeTest extends TestCase
{
    #[Test]
    public function storesLimitAndOffset(): void
    {
        $range = new SwatDBRange(10, 20);

        $this->assertSame(10, $range->getLimit());
        $this->assertSame(20, $range->getOffset());
    }

    #[Test]
    public function offsetDefaultsToZero(): void
    {
        $this->assertSame(0, (new SwatDBRange(10))->getOffset());
    }

    #[Test]
    public function limitMayBeNull(): void
    {
        $this->assertNull((new SwatDBRange(null, 5))->getLimit());
    }

    #[Test]
    public function addOffsetIncreasesOffset(): void
    {
        $range = new SwatDBRange(10, 5);
        $range->addOffset(10);
        $range->addOffset(3);

        $this->assertSame(18, $range->getOffset());
        $this->assertSame(10, $range->getLimit());
    }

    /**
     * @param array{?int, int} $a
     * @param array{?int, int} $b
     * @param array{?int, int} $expected
     */
    #[Test]
    #[DataProvider('combineProvider')]
    public function combineCoversBothRanges(array $a, array $b, array $expected): void
    {
        $first = new SwatDBRange(...$a);
        $second = new SwatDBRange(...$b);

        $combined = $first->combine($second);

        $this->assertSame($expected, [$combined->getLimit(), $combined->getOffset()]);
        $this->assertNotSame($first, $combined);

        // combine is symmetric
        $reverse = $second->combine($first);
        $this->assertSame($expected, [$reverse->getLimit(), $reverse->getOffset()]);
    }

    /**
     * @return iterable<string, array{array{?int, int}, array{?int, int}, array{?int, int}}>
     */
    public static function combineProvider(): iterable
    {
        yield 'documented example' => [[10, 100], [20, 160], [80, 100]];

        yield 'disjoint ranges' => [[10, 0], [10, 50], [60, 0]];

        yield 'contained range' => [[100, 0], [10, 20], [100, 0]];

        yield 'identical ranges' => [[10, 10], [10, 10], [10, 10]];

        yield 'first unlimited' => [[null, 10], [10, 0], [null, 0]];

        yield 'second unlimited' => [[10, 0], [null, 5], [null, 0]];
    }
}
