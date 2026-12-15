<?php

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SwatException::class)]
class SwatExceptionTest extends TestCase
{
    public function testWrappedThrowableIsThePreviousException()
    {
        $error = new TypeError('Oops', 42);
        $exception = new SwatException($error);

        $this->assertSame($error, $exception->getPrevious());
        $this->assertSame('Oops', $exception->getMessage());
        $this->assertSame(42, $exception->getCode());
        $this->assertSame($error->getFile(), $exception->getFile());
        $this->assertSame($error->getLine(), $exception->getLine());
        $this->assertSame(TypeError::class, $exception->getClass());
    }

    public function testMessageHasNoPreviousException()
    {
        $exception = new SwatException('Oops', 42);

        $this->assertNull($exception->getPrevious());
        $this->assertSame('Oops', $exception->getMessage());
        $this->assertSame(42, $exception->getCode());
        $this->assertSame(SwatException::class, $exception->getClass());
    }
}
