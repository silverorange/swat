<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * SwatDB::executeStoredProc() and SwatDB::executeStoredProcOne().
 *
 * Note: parameters are interpolated into the SQL as-is. Callers are
 * responsible for quoting them.
 *
 * @internal
 */
#[CoversClass(SwatDB::class)]
#[Group('database')]
class SwatDBStoredProcTest extends SwatDBIntegrationTestCase
{
    #[Test]
    public function executeStoredProcReturnsDefaultWrapper(): void
    {
        $rs = SwatDB::executeStoredProc($this->db, 'get_products_in_category', [1]);

        $this->assertInstanceOf(SwatDBDefaultRecordsetWrapper::class, $rs);
        $this->assertSame(['Apple', 'Banana'], $rs->getPropertyValues('title'));
    }

    #[Test]
    public function executeStoredProcAcceptsScalarParameter(): void
    {
        $rs = SwatDB::executeStoredProc($this->db, 'get_products_in_category', 2);

        $this->assertSame(['Carrot'], $rs->getPropertyValues('title'));
    }

    #[Test]
    public function executeStoredProcAcceptsNoParameters(): void
    {
        $rs = SwatDB::executeStoredProc($this->db, 'get_category_tree', []);

        $this->assertSame(['Vegetables', 'Fruit', 'Citrus'], $rs->getPropertyValues('title'));
    }

    #[Test]
    public function executeStoredProcDoesNotQuoteParameters(): void
    {
        $rs = SwatDB::executeStoredProc(
            $this->db,
            'add_numbers',
            ['1 + 1', $this->db->quote(3, 'integer')],
        );

        $this->assertSame(5, current(get_object_vars($rs->getFirst())));
    }

    #[Test]
    public function executeStoredProcWithWrapperClass(): void
    {
        $products = SwatDB::executeStoredProc(
            $this->db,
            'get_products_in_category',
            [1],
            SwatDBTestProductWrapper::class,
        );

        $this->assertInstanceOf(SwatDBTestProductWrapper::class, $products);
        $this->assertSame([1, 2], $products->getIndexes());
        $this->assertInstanceOf(SwatDBTestProduct::class, $products[1]);
    }

    #[Test]
    public function executeStoredProcWithWrapperInstance(): void
    {
        $wrapper = new SwatDBTestProductWrapper();

        $result = SwatDB::executeStoredProc($this->db, 'get_products_in_category', [3], $wrapper);

        $this->assertSame($wrapper, $result);
        $this->assertSame([4], $wrapper->getIndexes());
    }

    #[Test]
    #[Group('mdb2')]
    public function executeStoredProcWithNullWrapperReturnsMdb2Result(): void
    {
        $rs = SwatDB::executeStoredProc($this->db, 'get_products_in_category', [1], null);

        $this->assertInstanceOf(MDB2_Result_Common::class, $rs);
    }

    #[Test]
    public function executeStoredProcWithTypes(): void
    {
        $rs = SwatDB::executeStoredProc(
            $this->db,
            'add_numbers',
            [1, 2],
            SwatDBDefaultRecordsetWrapper::class,
            ['text'],
        );

        $this->assertSame('3', $rs->getFirst()->add_numbers);
    }

    #[Test]
    public function executeStoredProcThrowsOnError(): void
    {
        $this->expectException(SwatDBException::class);

        SwatDB::executeStoredProc($this->db, 'no_such_function', [1]);
    }

    #[Test]
    public function executeStoredProcOneReturnsSingleValue(): void
    {
        // current() on an object is deprecated as of PHP 8.1; suppress so the
        // assertion is about the return value
        $value = @SwatDB::executeStoredProcOne($this->db, 'add_numbers', [2, 3]);

        $this->assertSame(5, $value);
    }

    #[Test]
    public function executeStoredProcOneAcceptsScalarParameter(): void
    {
        $value = @SwatDB::executeStoredProcOne($this->db, 'get_products_in_category', 3);

        // first column of the first row
        $this->assertSame(4, $value);
    }

    #[Test]
    public function executeStoredProcOneThrowsOnError(): void
    {
        $this->expectException(SwatDBException::class);

        SwatDB::executeStoredProcOne($this->db, 'no_such_function', [1]);
    }
}
