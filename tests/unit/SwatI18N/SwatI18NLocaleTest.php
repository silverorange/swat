<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Most tests build locale objects from hand-written localeconv() data rather
 * than from the operating system's locales, so results do not depend on which
 * locales are installed. A few tests at the end exercise real system locales
 * and skip themselves when those are missing.
 *
 * @internal
 */
#[CoversClass(SwatI18NLocale::class)]
class SwatI18NLocaleTest extends TestCase
{
    private false|string $original_locale;

    protected function setUp(): void
    {
        $this->original_locale = SwatI18NLocale::setlocale(LC_ALL, '0');

        // clear the cache of locale objects so tests do not depend on the
        // order they run in
        SwatI18NLocale::clearLocaleCache();
    }

    protected function tearDown(): void
    {
        if ($this->original_locale !== false) {
            SwatI18NLocale::setlocale(LC_ALL, $this->original_locale);
        }
    }

    // Constructing locales from fixture data.

    /**
     * @return array<string, mixed>
     */
    private static function usInfo(): array
    {
        return [
            'decimal_point'     => '.',
            'thousands_sep'     => ',',
            'int_curr_symbol'   => 'USD ',
            'currency_symbol'   => '$',
            'mon_decimal_point' => '.',
            'mon_thousands_sep' => ',',
            'positive_sign'     => '',
            'negative_sign'     => '-',
            'int_frac_digits'   => 2,
            'frac_digits'       => 2,
            'p_cs_precedes'     => 1,
            'p_sep_by_space'    => 0,
            'n_cs_precedes'     => 1,
            'n_sep_by_space'    => 0,
            'p_sign_posn'       => 1,
            'n_sign_posn'       => 1,
            'grouping'          => [3, 3],
            'mon_grouping'      => [3, 3],
        ];
    }

    /**
     * @param array<string, mixed> $overrides values to replace in the US info
     */
    private static function makeLocale(
        array $overrides = [],
        string $preferred = 'en_US',
    ): SwatI18NLocale {
        $reflection = new ReflectionClass(SwatI18NLocale::class);
        $locale = $reflection->newInstanceWithoutConstructor();

        $reflection->getProperty('preferred_locale')->setValue(
            $locale,
            $preferred,
        );
        $reflection->getProperty('locale_info')->setValue(
            $locale,
            array_merge(self::usInfo(), $overrides),
        );

        foreach (
            [
                'buildNumberFormat',
                'buildNationalCurrencyFormat',
                'buildInternationalCurrencyFormat',
            ] as $method
        ) {
            $reflection->getMethod($method)->invoke($locale);
        }

        return $locale;
    }

    private static function germanLocale(): SwatI18NLocale
    {
        return self::makeLocale(
            [
                'decimal_point'     => ',',
                'thousands_sep'     => '.',
                'mon_decimal_point' => ',',
                'mon_thousands_sep' => '.',
                'int_curr_symbol'   => 'EUR ',
                'currency_symbol'   => '€',
                'p_cs_precedes'     => 0,
                'n_cs_precedes'     => 0,
                'p_sep_by_space'    => 1,
                'n_sep_by_space'    => 1,
            ],
            'de_DE',
        );
    }

    // Accessors and builders.

    #[Test]
    public function toStringReturnsPreferredLocale(): void
    {
        $this->assertSame(
            'fr_CA.UTF-8',
            (string) self::makeLocale(preferred: 'fr_CA.UTF-8'),
        );
    }

    #[Test]
    public function getLocaleInfoReturnsTheInfoArray(): void
    {
        $this->assertSame(
            self::usInfo(),
            self::makeLocale()->getLocaleInfo(),
        );
    }

    #[Test]
    public function numberFormatComesFromLocaleInfo(): void
    {
        $format = self::germanLocale()->getNumberFormat();

        $this->assertSame(',', $format->decimal_separator);
        $this->assertSame('.', $format->thousands_separator);
        $this->assertSame([3, 3], $format->grouping);
    }

    #[Test]
    public function nationalCurrencyFormatComesFromLocaleInfo(): void
    {
        $format = self::germanLocale()->getNationalCurrencyFormat();

        $this->assertSame('€', $format->symbol);
        $this->assertSame(2, $format->fractional_digits);
        $this->assertSame(0, $format->p_cs_precedes);
        $this->assertSame(1, $format->p_separate_by_space);
        $this->assertSame(1, $format->p_sign_position);
        $this->assertSame(',', $format->decimal_separator);
        $this->assertSame('.', $format->thousands_separator);
        $this->assertSame([3, 3], $format->grouping);
        $this->assertSame('', $format->p_sign);
        $this->assertSame('-', $format->n_sign);
    }

    #[Test]
    public function internationalCurrencyFormatUsesInternationalSymbolAndDigits(): void
    {
        $locale = self::makeLocale([
            'int_frac_digits' => 3,
            'frac_digits'     => 2,
        ]);

        $format = $locale->getInternationalCurrencyFormat();

        $this->assertSame('USD ', $format->symbol);
        $this->assertSame(3, $format->fractional_digits);
        $this->assertSame(2, $locale->getNationalCurrencyFormat()->fractional_digits);
    }

    #[Test]
    public function currencyDecimalSeparatorFallsBackToNumericOne(): void
    {
        $locale = self::makeLocale([
            'decimal_point'     => ',',
            'mon_decimal_point' => '',
        ]);

        $this->assertSame(
            ',',
            $locale->getNationalCurrencyFormat()->decimal_separator,
        );
        $this->assertSame(
            ',',
            $locale->getInternationalCurrencyFormat()->decimal_separator,
        );
    }

    #[Test]
    public function hebrewLocaleOverridesNationalSignAndSymbolPlacement(): void
    {
        $format = self::makeLocale(
            [
                'p_cs_precedes' => 1,
                'n_cs_precedes' => 1,
                'p_sign_posn'   => 4,
                'n_sign_posn'   => 4,
            ],
            'he_IL',
        )->getNationalCurrencyFormat();

        $this->assertFalse($format->p_cs_precedes);
        $this->assertFalse($format->n_cs_precedes);
        $this->assertSame(1, $format->p_sign_position);
        $this->assertSame(1, $format->n_sign_position);
    }

    #[Test]
    public function formatGettersReturnCopies(): void
    {
        $locale = self::makeLocale();

        $locale->getNumberFormat()->decimal_separator = '!';
        $locale->getNationalCurrencyFormat()->symbol = '!';
        $locale->getInternationalCurrencyFormat()->symbol = '!';

        $this->assertSame('.', $locale->getNumberFormat()->decimal_separator);
        $this->assertSame('$', $locale->getNationalCurrencyFormat()->symbol);
        $this->assertSame(
            'USD ',
            $locale->getInternationalCurrencyFormat()->symbol,
        );
    }

    #[Test]
    public function internationalCurrencySymbolDropsSpacingCharacter(): void
    {
        $this->assertSame(
            'USD',
            self::makeLocale()->getInternationalCurrencySymbol(),
        );
    }

    // formatNumber()

    /**
     * @param array<string, mixed> $format
     */
    #[Test]
    #[DataProvider('formatNumberProvider')]
    public function formatNumberFormatsWithUsConventions(
        float|int|string $value,
        ?int $decimals,
        array $format,
        string $expected,
    ): void {
        $this->assertSame(
            $expected,
            self::makeLocale()->formatNumber($value, $decimals, $format),
        );
    }

    /**
     * @return array<string, array{float|int|string, ?int, array<string, mixed>, string}>
     */
    public static function formatNumberProvider(): array
    {
        return [
            'zero'                 => [0, 2, [], '0.00'],
            'small integer'        => [5, 0, [], '5'],
            'thousands'            => [1234, 0, [], '1,234'],
            'exact thousand'       => [1000, 0, [], '1,000'],
            'inner zero group'     => [1000001, 0, [], '1,000,001'],
            'millions'             => [1234567.891, 2, [], '1,234,567.89'],
            'pads fraction'        => [1234.5, 2, [], '1,234.50'],
            'leading fraction 0'   => [0.05, 2, [], '0.05'],
            'negative'             => [-1234.5, 2, [], '-1,234.50'],
            'negative fraction'    => [-0.25, 2, [], '-0.25'],
            'rounds half up'       => [0.125, 2, [], '0.13'],
            'rounds to integer'    => [1234.6, 0, [], '1,235'],
            'numeric string'       => ['1234.5', 2, [], '1,234.50'],
            'precision from 1.5'   => [1.5, null, [], '1.5'],
            'precision from int'   => [100, null, [], '100'],
            'precision of 0.00012' => [0.00012, null, [], '0.00012'],
            'no grouping'          => [1234567, 0, ['grouping' => []], '1234567'],
            'no separator'         => [
                1234567,
                0,
                ['thousands_separator' => ''],
                '1234567',
            ],
            'european separators' => [
                1234.5,
                2,
                ['decimal_separator' => ',', 'thousands_separator' => '.'],
                '1.234,50',
            ],
            'indian grouping' => [
                12345678,
                0,
                ['grouping' => [3, 2]],
                '1,23,45,678',
            ],
            'zero repeats previous grouping' => [
                1234567,
                0,
                ['grouping' => [3, 0]],
                '1,234,567',
            ],
            'lone zero grouping disables grouping' => [
                1234567,
                0,
                ['grouping' => [0]],
                '1234567',
            ],
            'CHAR_MAX stops grouping' => [
                1234567,
                0,
                ['grouping' => [3, CHAR_MAX]],
                '1234,567',
            ],
            'CHAR_MAX grouping with a small value' => [
                999,
                0,
                ['grouping' => [3, CHAR_MAX]],
                '999',
            ],
            'CHAR_MAX grouping with a single digit' => [
                1,
                0,
                ['grouping' => [3, CHAR_MAX]],
                '1',
            ],
            'CHAR_MAX grouping with exactly one group' => [
                1000,
                0,
                ['grouping' => [3, CHAR_MAX]],
                '1,000',
            ],
        ];
    }

    #[Test]
    public function formatNumberRejectsInvalidFormatProperty(): void
    {
        $this->expectException(SwatException::class);

        self::makeLocale()->formatNumber(1, 0, ['bogus' => 1]);
    }

    // formatCurrency()

    /**
     * @param array<string, mixed> $format
     */
    #[Test]
    #[DataProvider('formatCurrencyProvider')]
    public function formatCurrencyFormatsNationalValues(
        float|int $value,
        array $format,
        string $expected,
    ): void {
        $this->assertSame(
            $expected,
            self::makeLocale()->formatCurrency(
                value: $value,
                international: false,
                format: $format,
            ),
        );
    }

    /**
     * @return array<string, array{float|int, array<string, mixed>, string}>
     */
    public static function formatCurrencyProvider(): array
    {
        return [
            'positive'                    => [1234.5, [], '$1,234.50'],
            'zero'                        => [0, [], '$0.00'],
            'negative'                    => [-1234.5, [], '-$1,234.50'],
            'rounds up'                   => [1.239, [], '$1.24'],
            'ties to even down'           => [0.125, [], '$0.12'],
            'ties to even up'             => [0.375, [], '$0.38'],
            'ties to even 0.625'          => [0.625, [], '$0.62'],
            'negative tie to even'        => [-0.125, [], '-$0.12'],
            'negative tie to odd'         => [-0.375, [], '-$0.38'],
            'next digit 5, not a tie'     => [1.28652, ['fractional_digits' => 3], '$1.287'],
            'next digit 5, negative'      => [-5.75522, [], '-$5.76'],
            'next digit 5, no fraction'   => [501.512, ['fractional_digits' => 0], '$502'],
            'ties to even 0.875'          => [0.875, [], '$0.88'],
            'no fraction'                 => [1234.5, ['fractional_digits' => 0], '$1,234'],
            'three fractions'             => [1.5, ['fractional_digits' => 3], '$1.500'],
            'missing digits default to 2' => [
                1.5,
                ['fractional_digits' => CHAR_MAX],
                '$1.50',
            ],
            'custom symbol'                         => [5, ['symbol' => '€'], '€5.00'],
            'no grouping'                           => [1234567, ['grouping' => []], '$1234567.00'],
            'empty negative sign defaults to minus' => [
                -5,
                ['n_sign' => ''],
                '-$5.00',
            ],
            'missing sign position defaults to 1' => [
                5,
                ['p_sign' => '+', 'p_sign_position' => CHAR_MAX],
                '+$5.00',
            ],
            'missing space flag defaults to none' => [
                5,
                ['p_separate_by_space' => CHAR_MAX],
                '$5.00',
            ],
        ];
    }

    /**
     * Positive values with a "+" sign so every position of the sign is visible.
     */
    #[Test]
    #[DataProvider('signPositionProvider')]
    public function formatCurrencyPlacesSignAndSymbol(
        int $sign_position,
        bool $precedes,
        bool $space,
        string $expected,
    ): void {
        $this->assertSame(
            $expected,
            self::makeLocale()->formatCurrency(
                value: 1,
                international: false,
                format: [
                    'p_sign'              => '+',
                    'p_sign_position'     => $sign_position,
                    'p_cs_precedes'       => $precedes,
                    'p_separate_by_space' => $space,
                ],
            ),
        );
    }

    /**
     * @return array<string, array{int, bool, bool, string}>
     */
    public static function signPositionProvider(): array
    {
        return [
            '0 precedes'        => [0, true, false, '($1.00)'],
            '0 precedes, space' => [0, true, true, '($ 1.00)'],
            '0 follows'         => [0, false, false, '(1.00$)'],
            '0 follows, space'  => [0, false, true, '(1.00 $)'],
            '1 precedes'        => [1, true, false, '+$1.00'],
            '1 precedes, space' => [1, true, true, '+$ 1.00'],
            '1 follows'         => [1, false, false, '+1.00$'],
            '1 follows, space'  => [1, false, true, '+1.00 $'],
            '2 precedes'        => [2, true, false, '$1.00+'],
            '2 precedes, space' => [2, true, true, '$ 1.00+'],
            '2 follows'         => [2, false, false, '1.00$+'],
            '2 follows, space'  => [2, false, true, '1.00 $+'],
            '3 precedes'        => [3, true, false, '+$1.00'],
            '3 precedes, space' => [3, true, true, '+$ 1.00'],
            '3 follows'         => [3, false, false, '1.00+$'],
            '3 follows, space'  => [3, false, true, '1.00 +$'],
            '4 precedes'        => [4, true, false, '$+1.00'],
            '4 precedes, space' => [4, true, true, '$+ 1.00'],
            '4 follows'         => [4, false, false, '1.00$+'],
            '4 follows, space'  => [4, false, true, '1.00 $+'],
        ];
    }

    #[Test]
    public function formatCurrencyDefaultsMissingSymbolPlacementToPreceding(): void
    {
        $this->assertSame(
            '$+1.00',
            self::makeLocale()->formatCurrency(
                value: 1,
                international: false,
                format: [
                    'p_sign'          => '+',
                    'p_sign_position' => 4,
                    'p_cs_precedes'   => CHAR_MAX,
                ],
            ),
        );
    }

    #[Test]
    public function unsetValuesReportedAsMinusOneAreTreatedAsCharMax(): void
    {
        // some C libraries (musl) report -1 rather than CHAR_MAX for fields
        // that are not available in the locale
        $reflection = new ReflectionClass(SwatI18NLocale::class);
        $normalize = $reflection->getMethod('normalizeUnsetValues');

        $lc = $normalize->invoke(
            $reflection->newInstanceWithoutConstructor(),
            array_merge(self::usInfo(), [
                'int_frac_digits' => -1,
                'frac_digits'     => -1,
                'p_cs_precedes'   => -1,
                'p_sep_by_space'  => -1,
                'n_cs_precedes'   => -1,
                'n_sep_by_space'  => -1,
                'p_sign_posn'     => -1,
                'n_sign_posn'     => -1,
                'grouping'        => [3, -1],
                'mon_grouping'    => [3, -1],
            ]),
        );

        foreach (
            [
                'int_frac_digits',
                'frac_digits',
                'p_cs_precedes',
                'p_sep_by_space',
                'n_cs_precedes',
                'n_sep_by_space',
                'p_sign_posn',
                'n_sign_posn',
            ] as $field
        ) {
            $this->assertSame(CHAR_MAX, $lc[$field], $field);
        }

        $this->assertSame([3, CHAR_MAX], $lc['grouping']);
        $this->assertSame([3, CHAR_MAX], $lc['mon_grouping']);

        // a locale built from that data formats with the defaults instead of
        // throwing or rounding to a negative number of digits
        $locale = self::makeLocale($lc);
        $this->assertSame('$1,234.57', $locale->formatCurrency(1234.567));
        $this->assertSame('-$1,234.00', $locale->formatCurrency(-1234));
    }

    #[Test]
    public function normalizingUnsetValuesKeepsValidValues(): void
    {
        $reflection = new ReflectionClass(SwatI18NLocale::class);
        $lc = $reflection
            ->getMethod('normalizeUnsetValues')
            ->invoke(
                $reflection->newInstanceWithoutConstructor(),
                self::usInfo(),
            );

        $this->assertSame(self::usInfo(), $lc);
    }

    #[Test]
    public function formatCurrencyUsesNegativeFormatForNegativeValues(): void
    {
        $locale = self::makeLocale([
            'n_sign_posn'    => 0,
            'n_cs_precedes'  => 0,
            'n_sep_by_space' => 1,
        ]);

        $this->assertSame(
            '(5.00 $)',
            $locale->formatCurrency(value: -5, international: false),
        );
        $this->assertSame(
            '$5.00',
            $locale->formatCurrency(value: 5, international: false),
        );
    }

    #[Test]
    public function formatCurrencyInternationalUsesInternationalSymbol(): void
    {
        $locale = self::makeLocale();

        $this->assertSame(
            'USD 1,234.50',
            $locale->formatCurrency(value: 1234.5, international: true),
        );
        $this->assertSame(
            '-USD 1,234.50',
            $locale->formatCurrency(value: -1234.5, international: true),
        );
    }

    #[Test]
    public function formatCurrencyInternationalTrimsSymbolWhenSeparatedBySpace(): void
    {
        $this->assertSame(
            'USD 5.00',
            self::makeLocale()->formatCurrency(
                value: 5,
                international: true,
                format: ['p_separate_by_space' => true],
            ),
        );
    }

    #[Test]
    public function formatCurrencyFollowsLocaleSymbolPlacement(): void
    {
        $this->assertSame(
            '1.234,50 €',
            self::germanLocale()->formatCurrency(1234.5),
        );
    }

    #[Test]
    public function formatCurrencyRejectsInvalidFormatProperty(): void
    {
        $this->expectException(SwatException::class);

        self::makeLocale()->formatCurrency(
            value: 1,
            international: false,
            format: ['bogus' => 1],
        );
    }

    // Parsing

    #[Test]
    #[DataProvider('parseFloatProvider')]
    public function parseFloatParsesUsFormats(
        string $string,
        ?float $expected,
    ): void {
        $this->assertSame($expected, self::makeLocale()->parseFloat($string));
    }

    /**
     * @return array<string, array{string, ?float}>
     */
    public static function parseFloatProvider(): array
    {
        return [
            'plain'                => ['1234.5', 1234.5],
            'grouped'              => ['1,234,567.25', 1234567.25],
            'badly grouped'        => ['12,34', 1234.0],
            'integer'              => ['42', 42.0],
            'negative'             => ['-1,234.5', -1234.5],
            'trailing negative'    => ['1,234.5-', -1234.5],
            'spaces ignored'       => [' 1 234.5 ', 1234.5],
            'leading fraction'     => ['.5', 0.5],
            'garbage'              => ['abc', null],
            'empty'                => ['', null],
            'two decimal points'   => ['1.2.3', null],
            'parentheses rejected' => ['(5.00)', null],
        ];
    }

    #[Test]
    public function parseFloatUsesLocaleSeparators(): void
    {
        $locale = self::germanLocale();

        $this->assertSame(1234.5, $locale->parseFloat('1.234,5'));
        $this->assertSame(-1234567.89, $locale->parseFloat('-1.234.567,89'));
        $this->assertSame(0.5, $locale->parseFloat(',5'));
    }

    #[Test]
    public function parseFloatIgnoresPositiveSign(): void
    {
        $locale = self::makeLocale(['positive_sign' => '+']);

        $this->assertSame(5.5, $locale->parseFloat('+5.5'));
    }

    #[Test]
    #[DataProvider('parseIntegerProvider')]
    public function parseIntegerParsesUsFormats(
        string $string,
        ?int $expected,
    ): void {
        $this->assertSame($expected, self::makeLocale()->parseInteger($string));
    }

    /**
     * @return array<string, array{string, ?int}>
     */
    public static function parseIntegerProvider(): array
    {
        return [
            'plain'              => ['1234', 1234],
            'grouped'            => ['1,234,567', 1234567],
            'negative'           => ['-5', -5],
            'trailing negative'  => ['5-', -5],
            'spaces ignored'     => [' 1 234 ', 1234],
            'truncates fraction' => ['12.7', 12],
            'zero'               => ['0', 0],
            'garbage'            => ['twelve', null],
            'empty'              => ['', null],
        ];
    }

    #[Test]
    public function parseIntegerUsesLocaleSeparators(): void
    {
        $this->assertSame(
            1234567,
            self::germanLocale()->parseInteger('1.234.567'),
        );
    }

    #[Test]
    public function parseIntegerAcceptsLimits(): void
    {
        $locale = self::makeLocale();

        $this->assertSame(
            PHP_INT_MAX,
            $locale->parseInteger((string) PHP_INT_MAX),
        );
        $this->assertSame(
            PHP_INT_MIN,
            $locale->parseInteger((string) PHP_INT_MIN),
        );
    }

    #[Test]
    public function parseIntegerThrowsWhenTooBig(): void
    {
        $this->expectException(SwatIntegerOverflowException::class);

        self::makeLocale()->parseInteger('99999999999999999999');
    }

    #[Test]
    public function parseIntegerThrowsWhenTooSmall(): void
    {
        $this->expectException(SwatIntegerOverflowException::class);

        self::makeLocale()->parseInteger('-99999999999999999999');
    }

    #[Test]
    #[DataProvider('parseCurrencyProvider')]
    public function parseCurrencyParsesUsFormats(
        string $string,
        ?float $expected,
    ): void {
        $this->assertSame(
            $expected,
            self::makeLocale()->parseCurrency($string),
        );
    }

    /**
     * @return array<string, array{string, ?float}>
     */
    public static function parseCurrencyProvider(): array
    {
        return [
            'symbol'               => ['$1,234.50', 1234.5],
            'negative'             => ['-$1,234.50', -1234.5],
            'negative after'       => ['$1,234.50-', -1234.5],
            'international symbol' => ['USD 5.00', 5.0],
            'no symbol'            => ['5.25', 5.25],
            'spaces ignored'       => ['$ 5.25', 5.25],
            'garbage'              => ['free', null],
            'empty'                => ['', null],
            'parentheses rejected' => ['($5.00)', null],
        ];
    }

    #[Test]
    public function parseCurrencyAcceptsParenthesesWhenLocaleUsesThem(): void
    {
        $locale = self::makeLocale(['n_sign_posn' => 0]);

        $this->assertSame(-5.0, $locale->parseCurrency('($5.00)'));
        $this->assertSame(5.0, $locale->parseCurrency('$5.00'));
    }

    #[Test]
    public function parseCurrencyUsesLocaleSymbolsAndSeparators(): void
    {
        $locale = self::germanLocale();

        $this->assertSame(1234.5, $locale->parseCurrency('1.234,50 €'));
        $this->assertSame(-1234.5, $locale->parseCurrency('-1.234,50 €'));
        $this->assertSame(7.0, $locale->parseCurrency('EUR 7,00'));
    }

    #[Test]
    public function parseCurrencyFallsBackToNumericDecimalPoint(): void
    {
        $locale = self::makeLocale([
            'decimal_point'     => ',',
            'mon_decimal_point' => '',
            'mon_thousands_sep' => '.',
        ]);

        $this->assertSame(1234.5, $locale->parseCurrency('$1.234,5'));
    }

    #[Test]
    public function formattedValuesParseBackToTheSameValue(): void
    {
        foreach ([self::makeLocale(), self::germanLocale()] as $locale) {
            $this->assertSame(
                -1234567.89,
                $locale->parseFloat($locale->formatNumber(-1234567.89, 2)),
            );
            $this->assertSame(
                1234.5,
                $locale->parseCurrency($locale->formatCurrency(1234.5)),
            );
        }
    }

    #[Test]
    public function parseUsesLocaleNegativeSignAndHyphen(): void
    {
        $locale = self::makeLocale(['negative_sign' => '−']);

        $this->assertSame(-5.5, $locale->parseFloat('−5.5'));
        $this->assertSame(-5.5, $locale->parseFloat('5.5−'));
        $this->assertSame(-5.5, $locale->parseFloat('-5.5'));
        $this->assertSame(-1234, $locale->parseInteger('−1,234'));
        $this->assertSame(-1234.5, $locale->parseCurrency('−$1,234.50'));
        $this->assertSame(5.5, $locale->parseFloat('5.5'));
    }

    #[Test]
    public function parseHandlesMultiCharacterNegativeSign(): void
    {
        $locale = self::makeLocale(['negative_sign' => '--']);

        $this->assertSame(-5.5, $locale->parseFloat('--5.5'));
        $this->assertSame(-5.5, $locale->parseFloat('-5.5'));
    }

    #[Test]
    public function negativeValuesRoundTripWithNonHyphenSign(): void
    {
        $locale = self::makeLocale(['negative_sign' => '−']);

        $formatted = $locale->formatCurrency(-1234.5);

        $this->assertSame('−$1,234.50', $formatted);
        $this->assertSame(-1234.5, $locale->parseCurrency($formatted));
    }

    // Real system locales

    #[Test]
    public function getThrowsForInvalidLocale(): void
    {
        $this->expectException(SwatException::class);

        SwatI18NLocale::get('xx_NOT_A_LOCALE.NOPE');
    }

    #[Test]
    public function getCachesLocaleObjects(): void
    {
        $this->assertSame(SwatI18NLocale::get('C'), SwatI18NLocale::get('C'));
    }

    #[Test]
    public function getWithoutArgumentUsesCurrentLocale(): void
    {
        SwatI18NLocale::setlocale(LC_ALL, 'C');

        $locale = SwatI18NLocale::get();

        $this->assertSame('C', (string) $locale);
        $this->assertSame('.', $locale->getNumberFormat()->decimal_separator);
    }

    #[Test]
    public function getDoesNotChangeTheSystemLocale(): void
    {
        SwatI18NLocale::setlocale(LC_ALL, 'C');

        SwatI18NLocale::get('C');

        $this->assertSame('C', SwatI18NLocale::setlocale(LC_ALL, '0'));
    }

    #[Test]
    public function cLocaleFormatsWithoutGrouping(): void
    {
        $locale = SwatI18NLocale::get('C');

        $this->assertSame('1234567.50', $locale->formatNumber(1234567.5, 2));
        $this->assertSame(1234.5, $locale->parseFloat('1234.5'));
    }

    #[Test]
    public function setlocaleReturnsFalseForInvalidLocale(): void
    {
        $this->assertFalse(
            SwatI18NLocale::setlocale(LC_ALL, 'xx_NOT_A_LOCALE.NOPE'),
        );
    }

    #[Test]
    public function setlocaleReturnsTheCurrentLocaleForZero(): void
    {
        SwatI18NLocale::setlocale(LC_ALL, 'C');

        $this->assertSame('C', SwatI18NLocale::setlocale(LC_ALL, '0'));
    }

    #[Test]
    public function setlocaleAcceptsCategorySpecificString(): void
    {
        SwatI18NLocale::setlocale(LC_ALL, 'C');

        $result = SwatI18NLocale::setlocale(
            LC_ALL,
            'LC_NUMERIC=C;LC_TIME=C;LC_UNKNOWN=zz',
        );

        $this->assertSame('C', $result);
    }

    #[Test]
    public function clearLocaleCacheForcesNewObjects(): void
    {
        $first = SwatI18NLocale::get('C');

        SwatI18NLocale::clearLocaleCache();

        $this->assertNotSame($first, SwatI18NLocale::get('C'));
    }

    #[Test]
    public function setThrowsWhenTheLocaleCannotBeSet(): void
    {
        $locale = self::makeLocale(preferred: 'xx_NOT_A_LOCALE.NOPE');

        $this->expectException(SwatException::class);

        $locale->set();
    }

    #[Test]
    public function resetWithoutSetDoesNothing(): void
    {
        SwatI18NLocale::setlocale(LC_ALL, 'C');

        SwatI18NLocale::get('C')->reset();

        $this->assertSame('C', SwatI18NLocale::setlocale(LC_ALL, '0'));
    }

    #[Test]
    public function resetTwiceDoesNothingTheSecondTime(): void
    {
        $name = $this->requireSystemLocale();
        SwatI18NLocale::setlocale(LC_ALL, 'C');
        $locale = SwatI18NLocale::get($name);

        $locale->set();
        $locale->reset();
        SwatI18NLocale::setlocale(LC_ALL, 'C');
        $locale->reset();

        $this->assertSame('C', SwatI18NLocale::setlocale(LC_ALL, '0'));
    }

    #[Test]
    public function setUsesThePreferredLocaleForArrayIdentifiers(): void
    {
        SwatI18NLocale::setlocale(LC_ALL, 'C');
        $locale = SwatI18NLocale::get(['xx_NOT_A_LOCALE.NOPE', 'C']);

        $locale->set(LC_NUMERIC);

        $this->assertSame('C', SwatI18NLocale::setlocale(LC_NUMERIC, '0'));
    }

    #[Test]
    public function formatNumberDetectsPrecisionUnderCommaDecimalSystemLocale(): void
    {
        $this->requireSystemLocale('de_DE');

        $this->assertSame('1.5', self::makeLocale()->formatNumber(1.5));
        $this->assertSame('1.234,5', self::germanLocale()->formatNumber(1234.5));
        $this->assertSame('0,125', self::germanLocale()->formatNumber(0.125));
    }

    #[Test]
    public function realGermanLocaleFormatsAndParsesWithCommaDecimal(): void
    {
        $locale = SwatI18NLocale::get($this->requireSystemLocale('de_DE'));

        $this->assertSame('1.234.567,89', $locale->formatNumber(1234567.89, 2));
        $this->assertSame('1.234,5', $locale->formatNumber(1234.5));
        $this->assertSame(1234.5, $locale->parseFloat('1.234,5'));
    }

    #[Test]
    public function realFrenchLocaleFormatsWithCommaDecimal(): void
    {
        $locale = SwatI18NLocale::get($this->requireSystemLocale('fr_FR'));

        $this->assertStringStartsWith(
            '1',
            $locale->formatNumber(1234.5),
        );
        $this->assertStringEndsWith(',5', $locale->formatNumber(1234.5));
        $this->assertSame(
            1234.5,
            $locale->parseFloat($locale->formatNumber(1234.5)),
        );
    }

    #[Test]
    public function formatCurrencyThrowsForInvalidSignPosition(): void
    {
        $this->expectException(SwatException::class);

        self::makeLocale()->formatCurrency(
            value: 1,
            international: false,
            format: ['p_sign_position' => 9],
        );
    }

    #[Test]
    public function setAndResetSwitchTheSystemLocale(): void
    {
        $name = $this->requireSystemLocale();
        SwatI18NLocale::setlocale(LC_ALL, 'C');

        $locale = SwatI18NLocale::get($name);

        $locale->set(LC_NUMERIC);
        $this->assertSame($name, SwatI18NLocale::setlocale(LC_NUMERIC, '0'));

        $locale->reset(LC_NUMERIC);
        $this->assertSame('C', SwatI18NLocale::setlocale(LC_NUMERIC, '0'));
    }

    #[Test]
    public function systemLocaleFormatsNumbersAndCurrency(): void
    {
        $locale = SwatI18NLocale::get($this->requireSystemLocale());

        $this->assertSame(
            '1,234,567.89',
            $locale->formatNumber(1234567.89, 2),
        );
        $this->assertSame('$1,234.50', $locale->formatCurrency(1234.5));
        $this->assertSame('-$1,234.50', $locale->formatCurrency(-1234.5));
        $this->assertSame('USD', $locale->getInternationalCurrencySymbol());
        $this->assertSame(1234.5, $locale->parseCurrency('$1,234.50'));
    }

    #[Test]
    public function getAcceptsArrayOfLocales(): void
    {
        $locale = SwatI18NLocale::get(['xx_NOT_A_LOCALE.NOPE', 'C']);

        $this->assertSame('C', (string) $locale);
    }

    #[Test]
    public function getDoesNotCacheInvalidLocalesFromAnArray(): void
    {
        SwatI18NLocale::get(['xx_NOT_A_LOCALE.NOPE', 'C']);

        $this->expectException(SwatException::class);

        SwatI18NLocale::get('xx_NOT_A_LOCALE.NOPE');
    }

    #[Test]
    public function getReturnsTheCachedLocaleForAnArray(): void
    {
        $first = SwatI18NLocale::get(['xx_NOT_A_LOCALE.NOPE', 'C']);

        $this->assertSame($first, SwatI18NLocale::get(['C']));
        $this->assertSame($first, SwatI18NLocale::get('C'));
    }

    #[Test]
    public function getThrowsWhenNoLocaleInArrayIsValid(): void
    {
        $this->expectException(SwatException::class);
        $this->expectExceptionMessage('xx_NOT_A_LOCALE.NOPE, yy_ALSO_NOT.NOPE');

        SwatI18NLocale::get(['xx_NOT_A_LOCALE.NOPE', 'yy_ALSO_NOT.NOPE']);
    }

    #[Test]
    public function getUsesTheFirstValidLocaleInAnArrayEvenIfALaterOneIsCached(): void
    {
        $name = $this->requireSystemLocale();
        SwatI18NLocale::setlocale(LC_ALL, 'C');
        $c = SwatI18NLocale::get('C');

        $locale = SwatI18NLocale::get([$name, 'C']);

        $this->assertNotSame($c, $locale);
        $this->assertSame(SwatI18NLocale::get($name), $locale);
    }

    #[Test]
    public function setlocaleAcceptsArrayOfLocales(): void
    {
        $result = SwatI18NLocale::setlocale(
            LC_ALL,
            ['xx_NOT_A_LOCALE.NOPE', 'C'],
        );

        $this->assertSame('C', $result);
    }

    #[Test]
    public function setlocaleReturnsFalseWhenNoLocaleInArrayIsValid(): void
    {
        $this->assertFalse(
            SwatI18NLocale::setlocale(LC_ALL, ['xx_NOT_A_LOCALE.NOPE']),
        );
    }

    /**
     * Gets the name of an installed UTF-8 locale for a language, or skips the
     * test.
     */
    private function requireSystemLocale(string $language = 'en_US'): string
    {
        foreach (["{$language}.UTF-8", "{$language}.utf8"] as $name) {
            if (SwatI18NLocale::setlocale(LC_ALL, $name) !== false) {
                return $name;
            }
        }

        $this->markTestSkipped("No {$language} UTF-8 locale installed.");
    }
}
