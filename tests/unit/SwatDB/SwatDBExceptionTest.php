<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SwatDBException::class)]
#[CoversClass(SwatDBMarshallException::class)]
#[CoversClass(SwatDBNoDatabaseException::class)]
class SwatDBExceptionTest extends TestCase
{
    #[Test]
    public function acceptsMessageAndCode(): void
    {
        $e = new SwatDBException('Something failed', 42);

        $this->assertInstanceOf(SwatException::class, $e);
        $this->assertSame('Something failed', $e->getMessage());
        $this->assertSame(42, $e->getCode());
    }

    #[Test]
    #[Group('mdb2')]
    public function acceptsPearError(): void
    {
        $error = new PEAR_Error('MDB2 Error: no such table', MDB2_ERROR_NOSUCHTABLE, null, null, 'native details');

        $e = new SwatDBException($error);

        $this->assertSame("MDB2 Error: no such table\nnative details", $e->getMessage());
        $this->assertSame(MDB2_ERROR_NOSUCHTABLE, $e->getCode());
    }

    #[Test]
    public function marshallExceptionKeepsProperty(): void
    {
        $e = new SwatDBMarshallException('Cannot marshall', 3, 'category');

        $this->assertInstanceOf(SwatDBException::class, $e);
        $this->assertSame('category', $e->getProperty());
        $this->assertSame(3, $e->getCode());
    }

    #[Test]
    public function noDatabaseExceptionIsSwatDBException(): void
    {
        $this->assertInstanceOf(SwatDBException::class, new SwatDBNoDatabaseException('none'));
    }
}
