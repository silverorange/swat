<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SwatI18NNumberFormat::class)]
class SwatI18NNumberFormatTest extends TestCase
{
    private SwatI18NNumberFormat $format;

    protected function setUp(): void
    {
        $this->format = new SwatI18NNumberFormat();
        $this->format->decimal_separator = '.';
        $this->format->thousands_separator = ',';
        $this->format->grouping = [3];
    }

    #[Test]
    public function overrideReturnsCopyWithNewValues(): void
    {
        $new = $this->format->override([
            'decimal_separator'   => ',',
            'thousands_separator' => '.',
        ]);

        $this->assertNotSame($this->format, $new);
        $this->assertSame(',', $new->decimal_separator);
        $this->assertSame('.', $new->thousands_separator);
        $this->assertSame([3], $new->grouping);
    }

    #[Test]
    public function overrideLeavesOriginalUntouched(): void
    {
        $this->format->override(['decimal_separator' => ',']);

        $this->assertSame('.', $this->format->decimal_separator);
    }

    #[Test]
    public function overrideReplacesGrouping(): void
    {
        $new = $this->format->override(['grouping' => [3, 2]]);

        $this->assertSame([3, 2], $new->grouping);
    }

    #[Test]
    public function overrideWithNullKeepsExistingValue(): void
    {
        $new = $this->format->override(['decimal_separator' => null]);

        $this->assertSame('.', $new->decimal_separator);
    }

    #[Test]
    public function overrideWithEmptyStringReplacesValue(): void
    {
        $new = $this->format->override(['thousands_separator' => '']);

        $this->assertSame('', $new->thousands_separator);
    }

    #[Test]
    public function overrideWithNoChangesReturnsEqualCopy(): void
    {
        $new = $this->format->override([]);

        $this->assertNotSame($this->format, $new);
        $this->assertEquals($this->format, $new);
    }

    #[Test]
    public function overrideInvalidPropertyThrows(): void
    {
        $this->expectException(SwatException::class);
        $this->expectExceptionMessage('invalid_property');

        $this->format->override(['invalid_property' => 'value']);
    }

    #[Test]
    public function overrideInvalidPropertyThrowsEvenWithValidOnes(): void
    {
        $this->expectException(SwatException::class);

        $this->format->override([
            'decimal_separator' => ',',
            'nope'              => 'x',
        ]);
    }

    #[Test]
    public function toStringDescribesFormat(): void
    {
        $this->assertSame(
            "decimal_separator => .\nthousands_separator => ,\ngrouping => 3\n",
            (string) $this->format,
        );
    }

    #[Test]
    public function toStringJoinsMultipleGroupings(): void
    {
        $new = $this->format->override(['grouping' => [3, 2]]);

        $this->assertSame(
            "decimal_separator => .\nthousands_separator => ,\ngrouping => 3, 2\n",
            (string) $new,
        );
    }

    #[Test]
    public function toStringAcceptsScalarGrouping(): void
    {
        $new = $this->format->override(['grouping' => 3]);

        $this->assertSame(
            "decimal_separator => .\nthousands_separator => ,\ngrouping => 3\n",
            (string) $new,
        );
    }
}
