<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversMethod(SwatDate::class, 'getISO8601')]
#[CoversMethod(SwatDate::class, 'getFormattedOffsetById')]
#[CoversMethod(SwatDate::class, 'addSeconds')]
#[CoversMethod(SwatDate::class, 'subtractSeconds')]
#[CoversMethod(SwatDate::class, 'addStrictMonths')]
#[CoversMethod(SwatDate::class, 'subtractStrictMonths')]
#[CoversMethod(SwatDate::class, 'formatLikeIntl')]
#[CoversMethod(SwatDate::class, 'getMonthName')]
#[CoversMethod(SwatDate::class, 'getIntervalFromSeconds')]
#[CoversMethod(SwatDate::class, 'getHumanReadableDateDiff')]
#[CoversMethod(SwatDate::class, 'getHumanReadableDateDiffWithWeeks')]
#[CoversMethod(SwatDate::class, 'getHumanReadableDateDiffWithWeeksAndDays')]
class SwatDateTest extends TestCase
{
    private string $default_time_zone;

    private string $default_locale;

    protected function setUp(): void
    {
        $this->default_time_zone = date_default_timezone_get();
        $this->default_locale = Locale::getDefault();

        date_default_timezone_set('UTC');
        Locale::setDefault('en_US');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->default_time_zone);
        Locale::setDefault($this->default_locale);
    }

    private function date(
        string $date = '2024-03-15 13:45:30',
        string $time_zone = 'UTC',
    ): SwatDate {
        return new SwatDate($date, new DateTimeZone($time_zone));
    }

    #[Test]
    public function iso8601CanIncludeMicrosecondsAndATimeZone(): void
    {
        $date = new SwatDate('2024-03-15 13:45:30.123456', new DateTimeZone('UTC'));

        $this->assertSame(
            '2024-03-15T13:45:30.123456Z',
            $date->getISO8601(
                SwatDate::ISO_EXTENDED
                | SwatDate::ISO_MICROTIME
                | SwatDate::ISO_TIME_ZONE,
            ),
        );
    }

    #[Test]
    public function basicIso8601CanIncludeMicrosecondsAndATimeZone(): void
    {
        $date = new SwatDate(
            '2024-01-15 12:00:00.5',
            new DateTimeZone('America/Toronto'),
        );

        $this->assertSame(
            '20240115T120000.500000-05:00',
            $date->getISO8601(
                SwatDate::ISO_BASIC
                | SwatDate::ISO_MICROTIME
                | SwatDate::ISO_TIME_ZONE,
            ),
        );
    }

    #[Test]
    public function iso8601OptionsWithoutMicrosecondsAreUnchanged(): void
    {
        $date = $this->date();

        $this->assertSame('2024-03-15T13:45:30Z', $date->getISO8601());
        $this->assertSame(
            '20240315T134530Z',
            $date->getISO8601(SwatDate::ISO_BASIC | SwatDate::ISO_TIME_ZONE),
        );
        $this->assertSame(
            '2024-03-15T13:45:30.000000',
            $date->getISO8601(SwatDate::ISO_EXTENDED | SwatDate::ISO_MICROTIME),
        );
    }

    #[Test]
    #[DataProvider('offsetProvider')]
    public function formattedOffsetsMatchThePhpOffset(
        string $time_zone,
        string $time,
        string $expected,
    ): void {
        $date = $this->date($time, $time_zone);

        foreach ([
            SwatDate::DF_ISO_8601_BASIC,
            SwatDate::DF_ISO_8601_EXTENDED,
            SwatDate::DF_RFC_2822,
        ] as $id) {
            $this->assertSame($expected, $date->getFormattedOffsetById($id));
        }

        // The ISO 8601 output uses the same offset as PHP's own "P" format
        // (apart from using Z for UTC).
        $this->assertSame(
            $time_zone === 'UTC' ? 'Z' : $date->format('P'),
            $date->getFormattedOffsetById(SwatDate::DF_ISO_8601_EXTENDED),
        );
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function offsetProvider(): array
    {
        return [
            'utc'                      => ['UTC', '2024-01-15 12:00:00', 'Z'],
            'whole hours west'         => ['America/Toronto', '2024-01-15 12:00:00', '-05:00'],
            'whole hours east'         => ['Asia/Tokyo', '2024-01-15 12:00:00', '+09:00'],
            'half hour east'           => ['Asia/Kolkata', '2024-01-15 12:00:00', '+05:30'],
            'quarter hour east'        => ['Asia/Kathmandu', '2024-01-15 12:00:00', '+05:45'],
            'half hour west'           => ['America/St_Johns', '2024-01-15 12:00:00', '-03:30'],
            'half hour west in summer' => ['America/St_Johns', '2024-07-15 12:00:00', '-02:30'],
            'half hour west past nine' => ['Pacific/Marquesas', '2024-01-15 12:00:00', '-09:30'],
        ];
    }

    #[Test]
    public function iso8601UsesTheCorrectNegativeHalfHourOffset(): void
    {
        $this->assertSame(
            '2024-01-15T12:00:00-03:30',
            $this->date('2024-01-15 12:00:00', 'America/St_Johns')->getISO8601(),
        );
    }

    #[Test]
    public function offsetForAnUnsupportedFormatIdStillThrows(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Unknown offset format for id '1'.");

        $this->date()->getFormattedOffsetById(SwatDate::DF_MDY);
    }

    #[Test]
    public function addSecondsAddsWholeSeconds(): void
    {
        $date = $this->date();

        $this->assertSame($date, $date->addSeconds(30));
        $this->assertSame('2024-03-15 13:46:00', $date->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function addSecondsSubtractsWholeNegativeSeconds(): void
    {
        $date = $this->date();
        $date->addSeconds(-31);

        $this->assertSame('2024-03-15 13:44:59', $date->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function addSecondsAddsFractionsOfASecond(): void
    {
        $date = $this->date();
        $date->addSeconds(1.5);

        $this->assertSame(
            '2024-03-15 13:45:31.500000',
            $date->format('Y-m-d H:i:s.u'),
        );
    }

    #[Test]
    public function addSecondsSubtractsFractionsOfASecond(): void
    {
        $date = $this->date();
        $date->addSeconds(-1.25);

        $this->assertSame(
            '2024-03-15 13:45:28.750000',
            $date->format('Y-m-d H:i:s.u'),
        );
    }

    #[Test]
    public function addSecondsAcceptsFractionsSmallerThanASecond(): void
    {
        $date = $this->date();
        $date->addSeconds(0.1);

        $this->assertSame('13:45:30.100000', $date->format('H:i:s.u'));
    }

    #[Test]
    public function addSecondsAcceptsNumericStrings(): void
    {
        $date = $this->date();
        $date->addSeconds('2.5');

        $this->assertSame('13:45:32.500000', $date->format('H:i:s.u'));
    }

    #[Test]
    public function subtractSecondsAcceptsFractions(): void
    {
        $date = $this->date();
        $date->subtractSeconds(0.5);

        $this->assertSame('13:45:29.500000', $date->format('H:i:s.u'));
    }

    #[Test]
    public function addStrictMonthsStillMovesToTheSameDayOfAnotherMonth(): void
    {
        $this->assertSame(
            '2024-05-15',
            $this->date('2024-03-15')->addStrictMonths(2)->format('Y-m-d'),
        );
        $this->assertSame(
            '2025-03-15',
            $this->date('2024-03-15')->addStrictMonths(12)->format('Y-m-d'),
        );
        $this->assertSame(
            '2023-11-15',
            $this->date('2024-02-15')->addStrictMonths(-3)->format('Y-m-d'),
        );
        $this->assertSame(
            '2023-02-15',
            $this->date('2024-03-15')->addStrictMonths(-13)->format('Y-m-d'),
        );
        $this->assertSame(
            '2024-01-15',
            $this->date('2024-03-15')->subtractStrictMonths(2)->format('Y-m-d'),
        );
    }

    #[Test]
    public function addStrictMonthsErrorReportsTheRequestedMonths(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage(
            'Can not add 1 whole months to 2024-01-31T00:00:00+00:00.',
        );

        $this->date('2024-01-31 00:00:00')->addStrictMonths(1);
    }

    #[Test]
    public function addStrictMonthsErrorReportsMoreThanTwelveMonths(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage(
            'Can not add 13 whole months to 2024-01-31T00:00:00+00:00.',
        );

        $this->date('2024-01-31 00:00:00')->addStrictMonths(13);
    }

    #[Test]
    public function addStrictMonthsErrorForNegativeMonthsSaysSubtract(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage(
            'Can not subtract 1 whole months from 2024-03-31T00:00:00+00:00.',
        );

        $this->date('2024-03-31 00:00:00')->addStrictMonths(-1);
    }

    #[Test]
    public function subtractStrictMonthsErrorSaysSubtract(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage(
            'Can not subtract 13 whole months from 2024-03-31T00:00:00+00:00.',
        );

        $this->date('2024-03-31 00:00:00')->subtractStrictMonths(13);
    }

    #[Test]
    public function monthNameFollowsTheDefaultLocale(): void
    {
        $this->assertSame('March', $this->date()->getMonthName());

        Locale::setDefault('fr_FR');
        $this->assertSame('mars', $this->date()->getMonthName());

        Locale::setDefault('en_US');
        $this->assertSame('March', $this->date()->getMonthName());
    }

    #[Test]
    public function formatLikeIntlWithoutALocaleUsesTheDefaultLocale(): void
    {
        $date = $this->date();

        $this->assertSame('March 15', $date->formatLikeIntl('MMMM d'));

        Locale::setDefault('fr_FR');
        $this->assertSame('mars 15', $date->formatLikeIntl('MMMM d'));
    }

    #[Test]
    public function formatLikeIntlWithALocaleIgnoresTheDefaultLocale(): void
    {
        Locale::setDefault('fr_FR');

        $this->assertSame(
            'March 15',
            $this->date()->formatLikeIntl('MMMM d', null, 'en_US'),
        );
    }

    #[Test]
    #[DataProvider('intervalProvider')]
    public function intervalFromSeconds(float|int $seconds, string $expected): void
    {
        $this->assertSame(
            $expected,
            SwatDate::getIntervalFromSeconds($seconds)->format(
                '%yy %mm %dd %hh %ii %ss',
            ),
        );
    }

    /**
     * @return array<string, array{0: float|int, 1: string}>
     */
    public static function intervalProvider(): array
    {
        return [
            'zero'                      => [0, '0y 0m 0d 0h 0i 0s'],
            'one second'                => [1, '0y 0m 0d 0h 0i 1s'],
            'under a minute'            => [59, '0y 0m 0d 0h 0i 59s'],
            'exactly a minute'          => [60, '0y 0m 0d 0h 1i 0s'],
            'a minute and a second'     => [61, '0y 0m 0d 0h 1i 1s'],
            'under an hour'             => [3599, '0y 0m 0d 0h 59i 59s'],
            'exactly an hour'           => [3600, '0y 0m 0d 1h 0i 0s'],
            'an hour and a second'      => [3601, '0y 0m 0d 1h 0i 1s'],
            'under a day'               => [86399, '0y 0m 0d 23h 59i 59s'],
            'exactly a day'             => [86400, '0y 0m 1d 0h 0i 0s'],
            'a day and a second'        => [86401, '0y 0m 1d 0h 0i 1s'],
            'a mixed amount'            => [90061, '0y 0m 1d 1h 1i 1s'],
            'under a month'             => [2591999, '0y 0m 29d 23h 59i 59s'],
            'exactly a month'           => [2592000, '0y 1m 0d 0h 0i 0s'],
            'a month and a second'      => [2592001, '0y 1m 0d 0h 0i 1s'],
            'under a year'              => [31535999, '0y 12m 4d 23h 59i 59s'],
            'exactly a year'            => [31536000, '1y 0m 0d 0h 0i 0s'],
            'a year and a second'       => [31536001, '1y 0m 0d 0h 0i 1s'],
            'exactly two years'         => [63072000, '2y 0m 0d 0h 0i 0s'],
            'a year, a month and a day' => [
                31536000 + 2592000 + 86400,
                '1y 1m 1d 0h 0i 0s',
            ],
            'negative is made positive' => [-5, '0y 0m 0d 0h 0i 5s'],
            'negative exact unit'       => [-3600, '0y 0m 0d 1h 0i 0s'],
            'fractions are dropped'     => [1.7, '0y 0m 0d 0h 0i 1s'],
        ];
    }

    #[Test]
    #[DataProvider('humanReadableDifferenceProvider')]
    public function humanReadableDifferenceUsesTheLargestWholeUnit(
        string $from,
        string $to,
        string $expected,
    ): void {
        $this->assertSame(
            $expected,
            $this->date($from)->getHumanReadableDateDiff($this->date($to)),
        );
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function humanReadableDifferenceProvider(): array
    {
        return [
            'seconds'              => ['2024-03-15 13:45:30', '2024-03-15 13:46:29', '59 seconds'],
            'exactly a minute'     => ['2024-03-15 13:45:30', '2024-03-15 13:46:30', '1 minute'],
            'exactly an hour'      => ['2024-03-15 13:45:30', '2024-03-15 14:45:30', '1 hour'],
            'exactly a day'        => ['2024-03-15 13:45:30', '2024-03-16 13:45:30', '1 day'],
            'exactly two days'     => ['2024-03-15 13:45:30', '2024-03-17 13:45:30', '2 days'],
            'a day and a second'   => ['2024-03-15 13:45:30', '2024-03-16 13:45:31', '1 day'],
            'exactly thirty days'  => ['2024-03-01 00:00:00', '2024-03-31 00:00:00', '1 month'],
            'exactly a year'       => ['2023-03-15 00:00:00', '2024-03-14 00:00:00', '1 year'],
            'direction is ignored' => ['2024-03-16 13:45:30', '2024-03-15 13:45:30', '1 day'],
        ];
    }

    #[Test]
    public function humanReadableDifferenceWithWeeksAtExactBoundaries(): void
    {
        $this->assertSame(
            '1 hour',
            $this->date('2024-03-15 13:45:30')->getHumanReadableDateDiffWithWeeks(
                $this->date('2024-03-15 14:45:30'),
            ),
        );
        $this->assertSame(
            '1 week',
            $this->date('2024-03-15 13:45:30')->getHumanReadableDateDiffWithWeeks(
                $this->date('2024-03-22 13:45:30'),
            ),
        );
    }

    #[Test]
    public function humanReadableDifferenceWithWeeksAndDaysAtExactBoundaries(): void
    {
        $this->assertSame(
            '1 day',
            $this->date('2024-03-15 13:45:30')->getHumanReadableDateDiffWithWeeksAndDays(
                $this->date('2024-03-16 13:45:30'),
            ),
        );
        $this->assertSame(
            '1 week and 2 days',
            $this->date('2024-03-15 13:45:30')->getHumanReadableDateDiffWithWeeksAndDays(
                $this->date('2024-03-24 13:45:30'),
            ),
        );
    }
}
