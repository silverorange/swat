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

    public function testMessageKeepsTheGivenPreviousException()
    {
        $error = new TypeError('Oops');
        $exception = new SwatException('It broke', 42, $error);

        $this->assertSame($error, $exception->getPrevious());
        $this->assertSame('It broke', $exception->getMessage());
        $this->assertSame(42, $exception->getCode());
        $this->assertSame(SwatException::class, $exception->getClass());
    }

    public function testWrappedThrowableIsKeptOverTheGivenPreviousException()
    {
        $error = new TypeError('Oops');
        $exception = new SwatException($error, 0, new Exception('Other'));

        $this->assertSame($error, $exception->getPrevious());
    }

    public function testMissingMessageIsEmptyWithoutADeprecation()
    {
        $deprecations = [];
        set_error_handler(
            function (int $level, string $message) use (&$deprecations): bool {
                $deprecations[] = $message;

                return true;
            },
            E_DEPRECATED
        );

        try {
            $exception = new SwatException();
            $subclass_exception = new SwatClassNotFoundException();
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $deprecations);
        $this->assertSame('', $exception->getMessage());
        $this->assertSame('', $subclass_exception->getMessage());
    }
}
