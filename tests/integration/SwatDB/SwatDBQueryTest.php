<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * Read-side behaviour of SwatDB: query(), queryOne(), queryRow(),
 * queryColumn(), queryOneFromTable(), queryRowFromTable() and exec().
 *
 * Several tests pin down how values come back from the database (PHP types,
 * lower-cased field names, trimmed trailing whitespace). These are properties
 * of the current MDB2 configuration that callers silently rely on, so a
 * replacement layer needs to reproduce them or the callers need auditing.
 *
 * @internal
 */
#[CoversClass(SwatDB::class)]
#[Group('database')]
class SwatDBQueryTest extends SwatDBIntegrationTestCase
{
    // {{{ query()

    #[Test]
    public function queryWrapsResultsInDefaultRecordsetWrapper(): void
    {
        $rs = SwatDB::query($this->db, 'select id, title from product order by id');

        $this->assertInstanceOf(SwatDBDefaultRecordsetWrapper::class, $rs);
        $this->assertCount(5, $rs);
        $this->assertInstanceOf(stdClass::class, $rs->getFirst());
        $this->assertSame(1, $rs->getFirst()->id);
        $this->assertSame('Apple', $rs->getFirst()->title);
        $this->assertSame('Mystery', $rs->getLast()->title);
    }

    #[Test]
    public function queryWithEmptyResultReturnsEmptyWrapper(): void
    {
        $rs = SwatDB::query($this->db, 'select * from product where false');

        $this->assertInstanceOf(SwatDBDefaultRecordsetWrapper::class, $rs);
        $this->assertCount(0, $rs);
        $this->assertNull($rs->getFirst());
    }

    #[Test]
    public function queryWithWrapperClassNameBuildsDataObjects(): void
    {
        $products = SwatDB::query(
            $this->db,
            'select * from product order by id',
            SwatDBTestProductWrapper::class,
        );

        $this->assertInstanceOf(SwatDBTestProductWrapper::class, $products);
        $this->assertCount(5, $products);
        $this->assertInstanceOf(SwatDBTestProduct::class, $products[3]);
        $this->assertSame('Carrot', $products[3]->title);
        $this->assertSame([1, 2, 3, 4, 5], $products->getIndexes());
    }

    #[Test]
    public function queryWithWrapperInstancePopulatesThatInstance(): void
    {
        $wrapper = new SwatDBTestProductWrapper();

        $result = SwatDB::query(
            $this->db,
            'select * from product where id in (1, 2) order by id',
            $wrapper,
        );

        $this->assertSame($wrapper, $result);
        $this->assertCount(2, $wrapper);
        $this->assertSame('Banana', $wrapper[2]->title);
    }

    #[Test]
    public function queryWithWrapperInstanceReplacesExistingRecords(): void
    {
        $wrapper = SwatDB::query(
            $this->db,
            'select * from product where id = 1',
            SwatDBTestProductWrapper::class,
        );

        SwatDB::query($this->db, 'select * from product where id = 2', $wrapper);

        $this->assertCount(1, $wrapper);
        $this->assertFalse(isset($wrapper[1]));
        $this->assertTrue(isset($wrapper[2]));
    }

    #[Test]
    public function queryWrapperRecordsReceiveTheDatabaseConnection(): void
    {
        $products = SwatDB::query(
            $this->db,
            'select * from product where id = 1',
            SwatDBTestProductWrapper::class,
        );

        // loading a sub-data-object requires a database on the record
        $this->assertSame('Fruit', $products[1]->category->title);
    }

    #[Test]
    #[Group('mdb2')]
    public function queryWithNullWrapperReturnsMdb2Result(): void
    {
        $rs = SwatDB::query($this->db, 'select id from product order by id', null);

        $this->assertInstanceOf(MDB2_Result_Common::class, $rs);

        $ids = [];
        while ($row = $rs->fetchRow(MDB2_FETCHMODE_OBJECT)) {
            $ids[] = $row->id;
        }

        $this->assertSame([1, 2, 3, 4, 5], $ids);
    }

    #[Test]
    public function queryWithExplicitTypesCastsColumns(): void
    {
        $rs = SwatDB::query(
            $this->db,
            'select id, price from product where id = 1',
            SwatDBDefaultRecordsetWrapper::class,
            ['text', 'float'],
        );

        $row = $rs->getFirst();
        $this->assertSame('1', $row->id);
        $this->assertSame(1.25, $row->price);
    }

    #[Test]
    public function queryThrowsSwatDBExceptionOnSqlError(): void
    {
        $this->expectException(SwatDBException::class);

        SwatDB::query($this->db, 'select * from no_such_table');
    }

    #[Test]
    public function queryExceptionMessageIncludesNativeError(): void
    {
        try {
            SwatDB::query($this->db, 'select * from no_such_table');
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException $e) {
            $this->assertStringContainsString('no_such_table', $e->getMessage());
        }
    }

    #[Test]
    #[Group('mdb2')]
    public function queryExceptionCodeIsMdb2ErrorCode(): void
    {
        try {
            SwatDB::query($this->db, 'select * from no_such_table');
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException $e) {
            $this->assertSame(MDB2_ERROR_NOSUCHTABLE, $e->getCode());
        }
    }

    // }}}
    // {{{ result value types

    #[Test]
    public function integerColumnsAreReturnedAsInt(): void
    {
        $row = SwatDB::queryRow($this->db, 'select id, category from product where id = 1');

        $this->assertSame(1, $row->id);
        $this->assertSame(1, $row->category);
    }

    #[Test]
    public function bigintColumnsAreReturnedAsInt(): void
    {
        $this->assertSame(5, SwatDB::queryOne($this->db, 'select count(*) from product'));
    }

    #[Test]
    public function numericColumnsAreReturnedAsString(): void
    {
        $this->assertSame(
            '1.25',
            SwatDB::queryOne($this->db, 'select price from product where id = 1'),
        );
    }

    #[Test]
    public function doubleColumnsAreReturnedAsFloat(): void
    {
        $this->assertSame(
            0.2,
            SwatDB::queryOne($this->db, 'select weight from product where id = 1'),
        );
    }

    #[Test]
    public function booleanColumnsAreReturnedAsBool(): void
    {
        $this->assertTrue(
            SwatDB::queryOne($this->db, 'select enabled from product where id = 1'),
        );
        $this->assertFalse(
            SwatDB::queryOne($this->db, 'select enabled from product where id = 3'),
        );
    }

    #[Test]
    public function timestampColumnsAreReturnedAsIsoString(): void
    {
        $this->assertSame(
            '2024-01-02 03:04:05',
            SwatDB::queryOne($this->db, 'select createdate from product where id = 1'),
        );
    }

    #[Test]
    public function nullValuesAreReturnedAsNull(): void
    {
        $row = SwatDB::queryRow($this->db, 'select * from product where id = 5');

        $this->assertNull($row->category);
        $this->assertNull($row->price);
        $this->assertNull($row->createdate);
        $this->assertNull($row->weight);
    }

    #[Test]
    public function emptyStringsAreNotConvertedToNull(): void
    {
        $this->pdo->exec("update product set title = '' where id = 5");

        $this->assertSame(
            '',
            SwatDB::queryOne($this->db, 'select title from product where id = 5'),
        );
    }

    #[Test]
    public function trailingWhitespaceIsTrimmedFromTextValues(): void
    {
        $this->pdo->exec("update product set title = '  padded  ' where id = 5");

        // leading whitespace is preserved, trailing whitespace is removed
        $this->assertSame(
            '  padded',
            SwatDB::queryOne($this->db, 'select title from product where id = 5'),
        );
    }

    #[Test]
    public function fieldNamesAreLowerCased(): void
    {
        $row = SwatDB::queryRow($this->db, 'select id as "MixedCase" from product where id = 1');

        $this->assertSame(['mixedcase' => 1], get_object_vars($row));
    }

    // }}}
    // {{{ queryOne()

    #[Test]
    public function queryOneReturnsFirstColumnOfFirstRow(): void
    {
        $this->assertSame(
            'Apple',
            SwatDB::queryOne($this->db, 'select title, id from product order by id'),
        );
    }

    #[Test]
    public function queryOneReturnsNullWhenNoRows(): void
    {
        $this->assertNull(
            SwatDB::queryOne($this->db, 'select title from product where false'),
        );
    }

    #[Test]
    public function queryOneCastsToRequestedType(): void
    {
        $this->assertSame('1', SwatDB::queryOne($this->db, 'select 1', 'text'));
        $this->assertSame(0.99, SwatDB::queryOne($this->db, 'select price from product where id = 4', 'float'));
        $this->assertSame(2, SwatDB::queryOne($this->db, "select '2'", 'integer'));
        $this->assertTrue(SwatDB::queryOne($this->db, "select 't'", 'boolean'));
    }

    #[Test]
    public function queryOneThrowsOnError(): void
    {
        $this->expectException(SwatDBException::class);

        SwatDB::queryOne($this->db, 'select no_such_column from product');
    }

    // }}}
    // {{{ queryRow()

    #[Test]
    public function queryRowReturnsFirstRowAsObject(): void
    {
        $row = SwatDB::queryRow($this->db, 'select id, title from product order by id desc');

        $this->assertInstanceOf(stdClass::class, $row);
        $this->assertSame(5, $row->id);
        $this->assertSame('Mystery', $row->title);
    }

    #[Test]
    public function queryRowReturnsNullWhenNoRows(): void
    {
        $this->assertNull(SwatDB::queryRow($this->db, 'select * from product where false'));
    }

    #[Test]
    public function queryRowCastsToRequestedTypes(): void
    {
        $row = SwatDB::queryRow(
            $this->db,
            'select id, price from product where id = 1',
            ['text', 'float'],
        );

        $this->assertSame('1', $row->id);
        $this->assertSame(1.25, $row->price);
    }

    #[Test]
    public function queryRowThrowsOnError(): void
    {
        $this->expectException(SwatDBException::class);

        SwatDB::queryRow($this->db, 'select from where');
    }

    // }}}
    // {{{ queryColumn()

    #[Test]
    public function queryColumnReturnsAllValuesOfColumn(): void
    {
        $ids = SwatDB::queryColumn($this->db, 'product', 'id');
        sort($ids);

        $this->assertSame([1, 2, 3, 4, 5], $ids);
    }

    #[Test]
    public function queryColumnDefaultsToIntegerType(): void
    {
        $values = SwatDB::queryColumn($this->db, 'product', 'category', 'id', 1);

        $this->assertSame([1], $values);
    }

    #[Test]
    public function queryColumnUsesFieldType(): void
    {
        $titles = SwatDB::queryColumn($this->db, 'product', 'text:title', 'category', 1);
        sort($titles);

        $this->assertSame(['Apple', 'Banana'], $titles);
    }

    #[Test]
    public function queryColumnFiltersByTypedIdField(): void
    {
        $ids = SwatDB::queryColumn($this->db, 'product', 'id', 'text:title', "O'Reilly");
        $this->assertSame([], $ids);

        $ids = SwatDB::queryColumn($this->db, 'product', 'id', 'text:title', 'Lemon');
        $this->assertSame([4], $ids);
    }

    #[Test]
    public function queryColumnReturnsEmptyArrayWhenNoRows(): void
    {
        $this->assertSame([], SwatDB::queryColumn($this->db, 'product', 'id', 'category', 999));
    }

    #[Test]
    public function queryColumnIsUsefulForBindingTables(): void
    {
        $tags = SwatDB::queryColumn($this->db, 'product_tag_binding', 'tag', 'product', 1);
        sort($tags);

        $this->assertSame([1, 3], $tags);
    }

    #[Test]
    public function queryColumnThrowsOnError(): void
    {
        $this->expectException(SwatDBException::class);

        SwatDB::queryColumn($this->db, 'no_such_table', 'id');
    }

    // }}}
    // {{{ queryOneFromTable()

    #[Test]
    public function queryOneFromTableReturnsValueForId(): void
    {
        $this->assertSame(
            'Carrot',
            SwatDB::queryOneFromTable($this->db, 'product', 'text:title', 'id', 3),
        );
    }

    #[Test]
    public function queryOneFromTableDefaultsToIntegerType(): void
    {
        $this->assertSame(
            2,
            SwatDB::queryOneFromTable($this->db, 'product', 'category', 'id', 3),
        );
    }

    #[Test]
    public function queryOneFromTableWithoutIdFieldReturnsFirstRowValue(): void
    {
        $this->assertSame(
            'Red',
            SwatDB::queryOneFromTable($this->db, 'tag where id = 1', 'text:title'),
        );
    }

    #[Test]
    public function queryOneFromTableReturnsNullWhenNoRows(): void
    {
        $this->assertNull(
            SwatDB::queryOneFromTable($this->db, 'product', 'text:title', 'id', 999),
        );
    }

    #[Test]
    public function queryOneFromTableQuotesId(): void
    {
        $this->assertSame(
            1,
            SwatDB::queryOneFromTable($this->db, 'product', 'id', 'text:sku', 'APL'),
        );
        $this->assertNull(
            SwatDB::queryOneFromTable($this->db, 'product', 'id', 'text:sku', "x' or 'a'='a"),
        );
    }

    // }}}
    // {{{ queryRowFromTable()

    #[Test]
    public function queryRowFromTableReturnsRequestedFields(): void
    {
        $row = SwatDB::queryRowFromTable(
            $this->db,
            'product',
            ['title', 'integer:category', 'boolean:enabled'],
            'id',
            1,
        );

        $this->assertInstanceOf(stdClass::class, $row);
        $this->assertSame(
            ['title' => 'Apple', 'category' => 1, 'enabled' => true],
            get_object_vars($row),
        );
    }

    #[Test]
    public function queryRowFromTableFieldsDefaultToText(): void
    {
        // the "text" default only affects how the field name is parsed; the
        // value comes back using the column's own type
        $row = SwatDB::queryRowFromTable($this->db, 'product', ['id', 'title'], 'id', 2);

        $this->assertSame('Banana', $row->title);
        $this->assertSame(2, $row->id);
    }

    #[Test]
    public function queryRowFromTableReturnsNullWhenNoRows(): void
    {
        $this->assertNull(
            SwatDB::queryRowFromTable($this->db, 'product', ['title'], 'id', 999),
        );
    }

    #[Test]
    public function queryRowFromTableSupportsTypedIdField(): void
    {
        $row = SwatDB::queryRowFromTable($this->db, 'product', ['id'], 'text:sku', 'APL');

        $this->assertSame(1, $row->id);
    }

    // }}}
    // {{{ exec()

    #[Test]
    public function execReturnsNumberOfAffectedRows(): void
    {
        $this->assertSame(
            2,
            SwatDB::exec($this->db, 'update product set enabled = false where category = 1'),
        );
        $this->assertSame(3, $this->countRows('product', 'not enabled'));
    }

    #[Test]
    public function execReturnsZeroWhenNoRowsAffected(): void
    {
        $this->assertSame(0, SwatDB::exec($this->db, 'delete from product where false'));
    }

    #[Test]
    public function execCanRunDdl(): void
    {
        SwatDB::exec($this->db, 'create table exec_test (id integer)');

        $this->assertSame(
            1,
            (int) $this->fetchValue(
                "select count(*) from information_schema.tables where table_schema = ? and table_name = 'exec_test'",
                [self::SCHEMA],
            ),
        );
    }

    #[Test]
    public function execThrowsOnError(): void
    {
        $this->expectException(SwatDBException::class);

        SwatDB::exec($this->db, 'insert into product (id) values (1)'); // duplicate key
    }

    #[Test]
    #[Group('mdb2')]
    public function execConstraintViolationHasMdb2ErrorCode(): void
    {
        try {
            SwatDB::exec($this->db, 'insert into product (id) values (1)');
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException $e) {
            $this->assertSame(MDB2_ERROR_CONSTRAINT, $e->getCode());
        }
    }

    // }}}
    // {{{ getFieldMax()

    #[Test]
    public function getFieldMaxReturnsMaximumValue(): void
    {
        $this->assertSame(5, SwatDB::getFieldMax($this->db, 'product', 'id'));
        $this->assertSame(3, SwatDB::getFieldMax($this->db, 'category', 'integer:id'));
    }

    #[Test]
    public function getFieldMaxReturnsNullForEmptyTable(): void
    {
        $this->assertNull(SwatDB::getFieldMax($this->db, 'counter', 'id'));
    }

    // }}}
    // {{{ debugging

    #[Test]
    public function debugModeOutputsQueries(): void
    {
        SwatDB::setDebug(true);

        $this->expectOutputRegex('/select title from product where id = 3.*Query #/s');

        $this->assertSame(
            'Carrot',
            SwatDB::queryOne($this->db, 'select title from product where id = 3'),
        );
    }

    #[Test]
    public function debugModeIsOffByDefault(): void
    {
        $this->expectOutputString('');

        SwatDB::queryOne($this->db, 'select 1');
    }

    // }}}
}
