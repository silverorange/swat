<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * Write-side helpers of SwatDB: insertRow(), updateRow(), deleteRow(),
 * updateColumn() and updateBinding().
 *
 * @internal
 */
#[CoversClass(SwatDB::class)]
#[Group('database')]
class SwatDBWriteTest extends SwatDBIntegrationTestCase
{
    // {{{ insertRow()

    #[Test]
    public function insertRowInsertsTypedValues(): void
    {
        SwatDB::insertRow(
            $this->db,
            'product',
            ['title', 'integer:category', 'float:price', 'boolean:enabled', 'timestamp:createdate'],
            [
                'title'      => "O'Reilly's Pear",
                'category'   => 2,
                'price'      => 3.5,
                'enabled'    => false,
                'createdate' => '2025-06-07 08:09:10',
            ],
        );

        $row = $this->fetchRow("select * from product where title = 'O''Reilly''s Pear'");

        $this->assertNotNull($row);
        $this->assertSame(2, $row['category']);
        $this->assertSame('3.50', $row['price']);
        $this->assertFalse($row['enabled']);
        $this->assertSame('2025-06-07 08:09:10', $row['createdate']);
    }

    #[Test]
    public function insertRowReturnsNewIdWhenIdFieldGiven(): void
    {
        $id = SwatDB::insertRow($this->db, 'tag', ['title'], ['title' => 'Green'], 'id');

        $this->assertSame(4, $id);
        $this->assertSame('Green', $this->fetchValue('select title from tag where id = ?', [$id]));
    }

    #[Test]
    public function insertRowReturnsNullWithoutIdField(): void
    {
        $this->assertNull(
            SwatDB::insertRow($this->db, 'tag', ['title'], ['title' => 'Green']),
        );
        $this->assertSame(4, $this->countRows('tag'));
    }

    #[Test]
    public function insertRowUsesNullForMissingValues(): void
    {
        SwatDB::insertRow(
            $this->db,
            'product',
            ['title', 'float:price', 'text:sku'],
            ['title' => 'No price'],
        );

        $row = $this->fetchRow("select * from product where title = 'No price'");
        $this->assertNull($row['price']);
        $this->assertNull($row['sku']);
    }

    #[Test]
    public function insertRowStoresExplicitNull(): void
    {
        SwatDB::insertRow(
            $this->db,
            'product',
            ['title', 'integer:category'],
            ['title' => 'Orphan', 'category' => null],
        );

        $this->assertNull($this->fetchValue("select category from product where title = 'Orphan'"));
    }

    #[Test]
    public function insertRowWithNoFieldsInsertsDefaults(): void
    {
        $id = SwatDB::insertRow($this->db, 'counter', [], [], 'id');

        $this->assertSame(1, $id);
        $this->assertSame(1, $this->countRows('counter'));
    }

    #[Test]
    public function insertRowThrowsAndInsertsNothingOnError(): void
    {
        try {
            SwatDB::insertRow(
                $this->db,
                'product',
                ['integer:id', 'title'],
                ['id' => 1, 'title' => 'Duplicate'],
            );
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException) {
        }

        $this->assertSame(0, $this->countRows('product', "title = 'Duplicate'"));
        $this->assertFalse($this->inTransaction(), 'transaction left open');
    }

    #[Test]
    public function insertRowWorksInsideAnOuterTransaction(): void
    {
        $transaction = new SwatDBTransaction($this->db);
        $id = SwatDB::insertRow($this->db, 'tag', ['title'], ['title' => 'Blue'], 'id');

        // not visible to other connections yet
        $this->assertSame(0, $this->countRows('tag', "title = 'Blue'"));

        $transaction->commit();

        $this->assertSame(4, $id);
        $this->assertSame(1, $this->countRows('tag', "title = 'Blue'"));
    }

    // }}}
    // {{{ updateRow()

    #[Test]
    public function updateRowUpdatesOnlyTheGivenRow(): void
    {
        SwatDB::updateRow(
            $this->db,
            'product',
            ['title', 'float:price', 'boolean:enabled'],
            ['title' => 'Granny Smith', 'price' => 2, 'enabled' => false],
            'id',
            1,
        );

        $this->assertSame(
            ['title' => 'Granny Smith', 'price' => '2.00', 'enabled' => false],
            $this->fetchRow('select title, price, enabled from product where id = 1'),
        );
        $this->assertSame('Banana', $this->fetchValue('select title from product where id = 2'));
    }

    #[Test]
    public function updateRowSetsMissingValuesToNull(): void
    {
        SwatDB::updateRow($this->db, 'product', ['title', 'text:sku'], ['title' => 'Apple'], 'id', 1);

        $this->assertNull($this->fetchValue('select sku from product where id = 1'));
    }

    #[Test]
    public function updateRowSupportsTypedIdField(): void
    {
        SwatDB::updateRow($this->db, 'product', ['title'], ['title' => 'Pomme'], 'text:sku', 'APL');

        $this->assertSame('Pomme', $this->fetchValue('select title from product where id = 1'));
    }

    #[Test]
    public function updateRowEscapesValues(): void
    {
        $title = "Robert'); drop table product; --";

        SwatDB::updateRow($this->db, 'product', ['title'], ['title' => $title], 'id', 1);

        $this->assertSame($title, $this->fetchValue('select title from product where id = 1'));
    }

    #[Test]
    public function updateRowThrowsOnError(): void
    {
        $this->expectException(SwatDBException::class);

        SwatDB::updateRow($this->db, 'product', ['integer:category'], ['category' => 999], 'id', 1);
    }

    // }}}
    // {{{ deleteRow()

    #[Test]
    public function deleteRowDeletesOnlyTheGivenRow(): void
    {
        SwatDB::deleteRow($this->db, 'product', 'id', 2);

        $this->assertSame([1, 3, 4, 5], $this->fetchColumn('select id from product order by id'));
    }

    #[Test]
    public function deleteRowSupportsTypedIdField(): void
    {
        SwatDB::deleteRow($this->db, 'tag', 'text:title', 'Organic');

        $this->assertSame([1, 2], $this->fetchColumn('select id from tag order by id'));
    }

    #[Test]
    public function deleteRowWithMissingIdIsANoop(): void
    {
        SwatDB::deleteRow($this->db, 'product', 'id', 999);

        $this->assertSame(5, $this->countRows('product'));
    }

    // }}}
    // {{{ updateColumn()

    #[Test]
    public function updateColumnUpdatesListedIds(): void
    {
        $count = SwatDB::updateColumn($this->db, 'product', 'boolean:enabled', false, 'id', [1, 2]);

        $this->assertSame(2, $count);
        // product 3 was already disabled
        $this->assertSame([1, 2, 3], $this->fetchColumn('select id from product where not enabled order by id'));
    }

    #[Test]
    public function updateColumnDefaultsToIntegerType(): void
    {
        SwatDB::updateColumn($this->db, 'product', 'category', '2', 'id', [4]);

        $this->assertSame(2, $this->fetchValue('select category from product where id = 4'));
    }

    #[Test]
    public function updateColumnAcceptsIterator(): void
    {
        $count = SwatDB::updateColumn(
            $this->db,
            'product',
            'text:title',
            'Renamed',
            'id',
            new ArrayIterator([3, 4]),
        );

        $this->assertSame(2, $count);
        $this->assertSame(2, $this->countRows('product', "title = 'Renamed'"));
    }

    #[Test]
    public function updateColumnAcceptsViewSelection(): void
    {
        $count = SwatDB::updateColumn(
            $this->db,
            'product',
            'text:title',
            'Selected',
            'id',
            new SwatViewSelection(['1', '5']),
        );

        $this->assertSame(2, $count);
        $this->assertSame([1, 5], $this->fetchColumn("select id from product where title = 'Selected' order by id"));
    }

    #[Test]
    public function updateColumnAppliesAdditionalWhereClause(): void
    {
        $count = SwatDB::updateColumn(
            $this->db,
            'product',
            'text:title',
            'Filtered',
            'id',
            [1, 2, 3],
            'enabled = true',
        );

        $this->assertSame(2, $count);
        $this->assertSame([1, 2], $this->fetchColumn("select id from product where title = 'Filtered' order by id"));
    }

    #[Test]
    public function updateColumnSupportsTypedIdField(): void
    {
        SwatDB::updateColumn($this->db, 'tag', 'text:title', 'Crimson', 'text:title', ['Red']);

        $this->assertSame('Crimson', $this->fetchValue('select title from tag where id = 1'));
    }

    #[Test]
    public function updateColumnCanSetNull(): void
    {
        SwatDB::updateColumn($this->db, 'product', 'integer:category', null, 'id', [1]);

        $this->assertNull($this->fetchValue('select category from product where id = 1'));
    }

    #[Test]
    public function updateColumnWithNoIdsDoesNothingAndReturnsNull(): void
    {
        $this->assertNull(
            SwatDB::updateColumn($this->db, 'product', 'text:title', 'Nope', 'id', []),
        );
        $this->assertSame(0, $this->countRows('product', "title = 'Nope'"));
    }

    // }}}
    // {{{ updateBinding()

    #[Test]
    public function updateBindingAddsAndRemovesRows(): void
    {
        // product 1 currently has tags 1 and 3
        SwatDB::updateBinding(
            $this->db,
            'product_tag_binding',
            'product',
            1,
            'tag',
            [2, 3],
            'tag',
            'id',
        );

        $this->assertSame(
            [2, 3],
            $this->fetchColumn('select tag from product_tag_binding where product = 1 order by tag'),
        );
    }

    #[Test]
    public function updateBindingLeavesOtherIdsAlone(): void
    {
        SwatDB::updateBinding($this->db, 'product_tag_binding', 'product', 1, 'tag', [], 'tag', 'id');

        $this->assertSame(0, $this->countRows('product_tag_binding', 'product = 1'));
        $this->assertSame(2, $this->countRows('product_tag_binding', 'product <> 1'));
    }

    #[Test]
    public function updateBindingIgnoresValuesNotInBoundTable(): void
    {
        SwatDB::updateBinding($this->db, 'product_tag_binding', 'product', 3, 'tag', [1, 999], 'tag', 'id');

        $this->assertSame(
            [1],
            $this->fetchColumn('select tag from product_tag_binding where product = 3'),
        );
    }

    #[Test]
    public function updateBindingAcceptsIterator(): void
    {
        SwatDB::updateBinding(
            $this->db,
            'product_tag_binding',
            'product',
            5,
            'tag',
            new SwatViewSelection(['1', '2', '3']),
            'tag',
            'id',
        );

        $this->assertSame(3, $this->countRows('product_tag_binding', 'product = 5'));
    }

    #[Test]
    public function updateBindingDoesNotDuplicateExistingRows(): void
    {
        SwatDB::updateBinding($this->db, 'product_tag_binding', 'product', 1, 'tag', [1, 3], 'tag', 'id');

        $this->assertSame(
            [1, 3],
            $this->fetchColumn('select tag from product_tag_binding where product = 1 order by tag'),
        );
    }

    #[Test]
    public function updateBindingRollsBackOnError(): void
    {
        try {
            // product 999 does not exist, so the insert violates the FK
            SwatDB::updateBinding($this->db, 'product_tag_binding', 'product', 999, 'tag', [1], 'tag', 'id');
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException) {
        }

        $this->assertSame(4, $this->countRows('product_tag_binding'));
        $this->assertFalse($this->inTransaction(), 'transaction left open');
    }

    // }}}
}
