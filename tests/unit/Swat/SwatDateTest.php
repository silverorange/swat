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
}
