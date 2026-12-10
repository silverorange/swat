<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SwatDBReadaheadIterator::class)]
class SwatDBReadaheadIteratorTest extends TestCase
{
    #[Test]
    public function iteratesWithCurrentAndNext(): void
    {
        $iterator = new SwatDBReadaheadIterator(['a', 'b', 'c']);

        $seen = [];
        while ($iterator->iterate()) {
            $seen[] = [$iterator->getKey(), $iterator->getCurrent(), $iterator->getNext(), $iterator->isLast()];
        }

        $this->assertSame(
            [
                [0, 'a', 'b', false],
                [1, 'b', 'c', false],
                [2, 'c', null, true],
            ],
            $seen,
        );
    }

    #[Test]
    public function exposesNextKey(): void
    {
        $iterator = new SwatDBReadaheadIterator(['x' => 1, 'y' => 2]);

        $iterator->iterate();
        $this->assertSame('x', $iterator->getKey());
        $this->assertSame('y', $iterator->getNextKey());

        $iterator->iterate();
        $this->assertNull($iterator->getNextKey());
    }

    #[Test]
    public function currentIsNullBeforeIterating(): void
    {
        $iterator = new SwatDBReadaheadIterator([1, 2]);

        $this->assertNull($iterator->getCurrent());
        $this->assertNull($iterator->getKey());
        $this->assertSame(1, $iterator->getNext());
    }

    #[Test]
    public function emptyIteratorDoesNotIterate(): void
    {
        $iterator = new SwatDBReadaheadIterator([]);

        $this->assertTrue($iterator->isLast());
        $this->assertFalse($iterator->iterate());
        $this->assertNull($iterator->getCurrent());
    }

    #[Test]
    public function rewindStartsOver(): void
    {
        $iterator = new SwatDBReadaheadIterator(['a', 'b']);
        $iterator->iterate();
        $iterator->iterate();

        $iterator->rewind();

        $this->assertNull($iterator->getCurrent());
        $this->assertTrue($iterator->iterate());
        $this->assertSame('a', $iterator->getCurrent());
    }

    #[Test]
    public function acceptsIterator(): void
    {
        $iterator = new SwatDBReadaheadIterator(new ArrayIterator([10, 20]));

        $this->assertTrue($iterator->iterate());
        $this->assertSame(10, $iterator->getCurrent());
        $this->assertSame(20, $iterator->getNext());
    }

    #[Test]
    public function acceptsRecordset(): void
    {
        $products = new SwatDBTestProductWrapper();
        $products->add(new SwatDBTestProduct(['id' => 7, 'title' => 'Seven']));
        $products->add(new SwatDBTestProduct(['id' => 9, 'title' => 'Nine']));

        $iterator = new SwatDBReadaheadIterator($products);

        $iterator->iterate();
        $this->assertSame(7, $iterator->getKey());
        $this->assertSame('Nine', $iterator->getNext()->title);
    }

    #[Test]
    public function stopsAtNullValues(): void
    {
        // documented limitation: a null item is indistinguishable from the end
        $iterator = new SwatDBReadaheadIterator(['a', null, 'c']);

        $this->assertTrue($iterator->iterate());
        $this->assertFalse($iterator->iterate());
    }

    #[Test]
    public function rejectsNonIterables(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SwatDBReadaheadIterator('nope'); // @phpstan-ignore argument.type
    }
}
