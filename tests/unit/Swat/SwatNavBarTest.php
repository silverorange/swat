<?php

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SwatNavBar::class)]
class SwatNavBarTest extends TestCase
{
    public function testPoppingTooManyEntriesSaysHowManyThereAre()
    {
        $navbar = new SwatNavBar();
        $navbar->createEntry('Home');

        $this->expectOutputString('');
        $this->expectException(SwatException::class);
        $this->expectExceptionMessage(
            'Unable to pop 2 entries. NavBar only contains 1 entries.'
        );

        $navbar->popEntries(2);
    }
}
