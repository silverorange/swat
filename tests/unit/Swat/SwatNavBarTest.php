<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SwatNavBar::class)]
class SwatNavBarTest extends TestCase
{
    private function makeNavBar(string ...$titles): SwatNavBar
    {
        $navbar = new SwatNavBar('nav');
        foreach ($titles as $title) {
            $navbar->createEntry($title);
        }

        return $navbar;
    }

    /**
     * @param array<SwatNavBarEntry> $entries
     *
     * @return list<string>
     */
    private function titles(array $entries): array
    {
        return array_map(fn ($entry) => $entry->title, $entries);
    }

    #[Test]
    public function poppingTooManyEntriesSaysHowManyThereAre(): void
    {
        $navbar = new SwatNavBar();
        $navbar->createEntry('Home');

        $this->expectOutputString('');
        $this->expectException(SwatException::class);
        $this->expectExceptionMessage(
            'Unable to pop 2 entries. NavBar only contains 1 entries.',
        );

        $navbar->popEntries(2);
    }

    #[Test]
    public function popEntriesRemovesAndReturnsTheLastEntries(): void
    {
        $navbar = $this->makeNavBar('a', 'b', 'c');
        $popped = $navbar->popEntries(2);

        $this->assertSame(['b', 'c'], $this->titles($popped));
        $this->assertCount(1, $navbar);
        $this->assertSame('a', $navbar->getLastEntry()->title);
    }

    #[Test]
    public function popEntriesCanPopEveryEntry(): void
    {
        $navbar = $this->makeNavBar('a', 'b');

        $this->assertSame(['a', 'b'], $this->titles($navbar->popEntries(2)));
        $this->assertCount(0, $navbar);
    }

    #[Test]
    public function poppingZeroEntriesDoesNothing(): void
    {
        $navbar = $this->makeNavBar('a', 'b', 'c');

        $this->assertSame([], $navbar->popEntries(0));
        $this->assertCount(3, $navbar);
    }

    #[Test]
    public function poppingZeroEntriesFromAnEmptyNavBarDoesNothing(): void
    {
        $navbar = new SwatNavBar();

        $this->assertSame([], $navbar->popEntries(0));
        $this->assertCount(0, $navbar);
    }

    #[Test]
    public function poppingANegativeNumberOfEntriesDoesNothing(): void
    {
        $navbar = $this->makeNavBar('a', 'b', 'c');

        $this->assertSame([], $navbar->popEntries(-1));
        $this->assertCount(3, $navbar);
    }

    #[Test]
    public function negativePositionsCountBackFromTheLastEntry(): void
    {
        $navbar = $this->makeNavBar('a', 'b', 'c', 'd');

        $this->assertSame('a', $navbar->getEntryByPosition(0)->title);
        $this->assertSame('d', $navbar->getEntryByPosition(3)->title);

        // -1 is the entry before the last one, as documented. Use
        // getLastEntry() for the last entry.
        $this->assertSame('c', $navbar->getEntryByPosition(-1)->title);
        $this->assertSame('b', $navbar->getEntryByPosition(-2)->title);
        $this->assertSame('a', $navbar->getEntryByPosition(-3)->title);
        $this->assertSame('d', $navbar->getLastEntry()->title);
    }

    #[Test]
    public function missingPositionErrorNamesThePositionThatWasAskedFor(): void
    {
        $navbar = $this->makeNavBar('a', 'b');

        $this->expectException(SwatException::class);
        $this->expectExceptionMessage(
            'Navbar does not contain an entry at position 5.',
        );

        $navbar->getEntryByPosition(5);
    }

    #[Test]
    public function missingNegativePositionErrorNamesThePositionThatWasAskedFor(): void
    {
        $navbar = $this->makeNavBar('a', 'b');

        $this->expectException(SwatException::class);
        $this->expectExceptionMessage(
            'Navbar does not contain an entry at position -2.',
        );

        // The adjusted position is -1, but the caller asked for -2.
        $navbar->getEntryByPosition(-2);
    }

    #[Test]
    public function nullSeparatorDisplaysNothingBetweenEntries(): void
    {
        $navbar = $this->makeNavBar('a', 'b');
        $navbar->separator = null;

        $errors = [];
        set_error_handler(
            function (int $errno, string $errstr) use (&$errors): bool {
                $errors[] = $errstr;

                return true;
            },
        );

        ob_start();

        try {
            $navbar->display();
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
            restore_error_handler();
        }

        $this->assertSame([], $errors);
        $this->assertSame(
            '<div id="nav" class="swat-nav-bar">'
                . '<span class="swat-navbar-first">a</span>'
                . '<span>b</span></div>',
            $output,
        );
    }

    #[Test]
    public function separatorIsStillDisplayedBetweenEntries(): void
    {
        $navbar = $this->makeNavBar('a', 'b');
        $navbar->separator = ' > ';

        ob_start();

        try {
            $navbar->display();
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertStringContainsString('</span> &gt; <span>', $output);
    }
}
