<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SwatI18NCurrencyFormat::class)]
class SwatI18NCurrencyFormatTest extends TestCase
{
    private SwatI18NCurrencyFormat $format;

    protected function setUp(): void
    {
        $this->format = new SwatI18NCurrencyFormat();
        $this->format->decimal_separator = '.';
        $this->format->thousands_separator = ',';
        $this->format->grouping = [3];
        $this->format->fractional_digits = 2;
        $this->format->p_cs_precedes = true;
        $this->format->n_cs_precedes = false;
        $this->format->p_separate_by_space = false;
        $this->format->n_separate_by_space = true;
        $this->format->p_sign_position = 1;
        $this->format->n_sign_position = 4;
        $this->format->p_sign = '+';
        $this->format->n_sign = '-';
        $this->format->symbol = '$';
    }

    #[Test]
    public function isANumberFormat(): void
    {
        $this->assertInstanceOf(SwatI18NNumberFormat::class, $this->format);
    }

    #[Test]
    public function overrideReplacesCurrencyProperties(): void
    {
        $new = $this->format->override([
            'symbol'            => '€',
            'fractional_digits' => 0,
            'p_cs_precedes'     => false,
        ]);

        $this->assertInstanceOf(SwatI18NCurrencyFormat::class, $new);
        $this->assertNotSame($this->format, $new);
        $this->assertSame('€', $new->symbol);
        $this->assertSame(0, $new->fractional_digits);
        $this->assertFalse($new->p_cs_precedes);

        // untouched properties carry over, including inherited ones
        $this->assertSame('-', $new->n_sign);
        $this->assertSame(',', $new->thousands_separator);

        // the original is unchanged
        $this->assertSame('$', $this->format->symbol);
        $this->assertSame(2, $this->format->fractional_digits);
    }

    #[Test]
    public function overrideFalseReplacesTrue(): void
    {
        $new = $this->format->override(['p_cs_precedes' => false]);

        $this->assertFalse($new->p_cs_precedes);
    }

    #[Test]
    public function overrideInvalidPropertyThrows(): void
    {
        $this->expectException(SwatException::class);

        $this->format->override(['not_a_property' => 1]);
    }

    #[Test]
    public function toStringIncludesNumberAndCurrencyProperties(): void
    {
        $expected = implode("\n", [
            'decimal_separator => .',
            'thousands_separator => ,',
            'grouping => 3',
            'fractional_digits => 2',
            'p_cs_precedes => true',
            'n_cs_precedes => false',
            'p_separate_by_space => false',
            'n_separate_by_space => true',
            'p_sign_position => 1',
            'n_sign_position => 4',
            'p_sign => +',
            'n_sign => -',
            'symbol => $',
            '',
        ]);

        $this->assertSame($expected, (string) $this->format);
    }
}
