<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * Database-backed behaviour of SwatDBRecordsetWrapper: building from a
 * result set, loading/saving/deleting and efficient loading of related
 * objects.
 *
 * @internal
 */
#[CoversClass(SwatDBRecordsetWrapper::class)]
#[Group('database')]
class SwatDBRecordsetWrapperPersistenceTest extends SwatDBIntegrationTestCase
{
    #[Test]
    public function recordsAreIndexedByIndexField(): void
    {
        $products = $this->queryProducts('select * from product where id in (2, 4) order by id');

        $this->assertSame([2, 4], $products->getIndexes());
        $this->assertSame('Lemon', $products[4]->title);
        $this->assertFalse(isset($products[0]));
    }

    #[Test]
    public function unindexedRecordsAreAccessedByPosition(): void
    {
        $products = SwatDB::query(
            $this->db,
            'select * from product where id in (2, 4) order by id',
            SwatDBTestUnindexedProductWrapper::class,
        );

        $this->assertSame('Banana', $products[0]->title);
        $this->assertSame('Lemon', $products[1]->title);
    }

    #[Test]
    public function readOnlyOptionIsPassedToRecords(): void
    {
        $wrapper = new SwatDBTestProductWrapper(null, ['read_only' => true]);
        SwatDB::query($this->db, 'select * from product where id = 1', $wrapper);

        $wrapper[1]->title = 'Changed';

        $this->assertFalse($wrapper[1]->isModified());
    }

    #[Test]
    public function recordsAreNotModifiedAfterLoading(): void
    {
        $products = $this->queryProducts('select * from product');

        $this->assertFalse($products->isModified());
    }

    #[Test]
    public function saveUpdatesModifiedRecords(): void
    {
        $products = $this->queryProducts('select * from product where category = 1');
        $products[1]->title = 'Apple 2';
        $products[2]->price = '9.99';

        $this->assertTrue($products->isModified());

        $products->save();

        $this->assertFalse($products->isModified());
        $this->assertSame('Apple 2', $this->fetchValue('select title from product where id = 1'));
        $this->assertSame('9.99', $this->fetchValue('select price from product where id = 2'));
    }

    #[Test]
    public function saveInsertsAddedRecordsAndIndexesThem(): void
    {
        $products = $this->queryProducts('select * from product where category = 1');

        $kiwi = new SwatDBTestProduct();
        $kiwi->title = 'Kiwi';
        $kiwi->category = 1;
        $products->add($kiwi);

        $products->save();

        $this->assertSame(6, $kiwi->id);
        $this->assertSame($kiwi, $products[6]);
        $this->assertSame(1, $this->countRows('product', "title = 'Kiwi' and category = 1"));
    }

    #[Test]
    public function saveDeletesRemovedRecords(): void
    {
        $products = $this->queryProducts('select * from product where category = 1');
        $products->remove($products[1]);
        unset($products[2]);

        $this->assertTrue($products->isModified());

        $products->save();

        $this->assertSame([3, 4, 5], $this->fetchColumn('select id from product order by id'));
        $this->assertFalse($products->isModified());
    }

    #[Test]
    public function replacingAnIndexedRecordDeletesOriginalAndInsertsReplacement(): void
    {
        $products = $this->queryProducts('select * from product where id = 1');

        $replacement = new SwatDBTestProduct();
        $replacement->title = 'Replacement';
        $replacement->category = 1;
        $products[1] = $replacement;

        $products->save();

        $this->assertSame(0, $this->countRows('product', 'id = 1'));
        $this->assertSame(1, $this->countRows('product', "title = 'Replacement'"));
        $this->assertSame($replacement, $products[$replacement->id]);
    }

    #[Test]
    public function saveIsAtomic(): void
    {
        $products = $this->queryProducts('select * from product where category = 1');
        $products[1]->title = 'Changed';
        $products[2]->category = 999; // FK violation

        try {
            $products->save();
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException) {
        }

        $this->assertSame('Apple', $this->fetchValue('select title from product where id = 1'));
        $this->assertFalse($this->inTransaction(), 'transaction left open');
    }

    #[Test]
    public function saveWithoutDatabaseThrows(): void
    {
        $this->expectException(SwatDBNoDatabaseException::class);

        (new SwatDBTestProductWrapper())->save();
    }

    #[Test]
    public function removingBindingRecordsDoesNotDeleteRows(): void
    {
        // binding objects have no id_field, so they can be inserted but not
        // deleted through a recordset
        $bindings = SwatDB::query(
            $this->db,
            'select * from product_tag_binding where product = 1',
            SwatDBTestBindingWrapper::class,
        );
        $bindings->removeAll();
        $bindings->save();

        $this->assertSame(2, $this->countRows('product_tag_binding', 'product = 1'));
    }

    #[Test]
    public function deleteRemovesAllRecordsFromDatabase(): void
    {
        $products = $this->queryProducts('select * from product where category = 1');

        $products->delete();

        $this->assertCount(0, $products);
        $this->assertSame([3, 4, 5], $this->fetchColumn('select id from product order by id'));
    }

    #[Test]
    public function loadLoadsRecordsByIndex(): void
    {
        $products = new SwatDBTestProductWrapper();
        $products->setDatabase($this->db);

        $this->assertTrue($products->load([3, 1]));
        $this->assertSame([3, 1], $products->getIndexes());
        $this->assertSame('Carrot', $products[3]->title);
    }

    #[Test]
    public function loadFailsAtomicallyWhenARecordIsMissing(): void
    {
        $products = $this->queryProducts('select * from product where id = 5');

        $this->assertFalse($products->load([1, 999]));
        $this->assertSame([5], $products->getIndexes());
    }

    #[Test]
    public function loadRequiresRecordableRowWrapperClass(): void
    {
        $wrapper = new class extends SwatDBDefaultRecordsetWrapper {
            protected function init()
            {
                parent::init();
                $this->row_wrapper_class = stdClass::class;
            }
        };

        $this->expectException(SwatInvalidClassException::class);

        $wrapper->load([1]);
    }

    #[Test]
    public function loadAllSubDataObjectsAttachesSharedInstances(): void
    {
        $products = $this->queryProducts('select * from product order by id');

        $categories = $products->loadAllSubDataObjects(
            'category',
            $this->db,
            'select * from category where id in (%s)',
            SwatDBTestCategoryWrapper::class,
        );

        $this->assertInstanceOf(SwatDBTestCategoryWrapper::class, $categories);
        $this->assertSame([1, 2, 3], $categories->getIndexes());

        $this->assertSame($categories[1], $products[1]->category);
        $this->assertSame($products[1]->category, $products[2]->category);
        $this->assertSame('Vegetables', $products[3]->category->title);
        $this->assertNull($products[5]->category);
    }

    #[Test]
    public function loadAllSubDataObjectsReturnsNullWhenNothingToLoad(): void
    {
        $products = $this->queryProducts('select * from product where id = 5');

        $this->assertNull(
            $products->loadAllSubDataObjects(
                'category',
                $this->db,
                'select * from category where id in (%s)',
                SwatDBTestCategoryWrapper::class,
            ),
        );
    }

    #[Test]
    public function loadAllSubDataObjectsSupportsTextType(): void
    {
        $notes = SwatDB::query($this->db, 'select * from product_note order by id', SwatDBTestNoteWrapper::class);

        $products = $notes->loadAllSubDataObjects(
            'product',
            $this->db,
            'select * from product where id::text in (%s)',
            SwatDBTestProductWrapper::class,
            'text',
        );

        $this->assertSame([1, 3], $products->getIndexes());
        $this->assertSame('Carrot', $notes[3]->product->title);
    }

    #[Test]
    public function loadAllSubRecordsetsGroupsChildRecords(): void
    {
        $products = $this->queryProducts('select * from product where id in (1, 2, 3) order by id');

        $notes = $products->loadAllSubRecordsets(
            'notes',
            SwatDBTestNoteWrapper::class,
            'product_note',
            'product',
        );

        $this->assertInstanceOf(SwatDBTestNoteWrapper::class, $notes);
        $this->assertCount(3, $notes);

        $this->assertInstanceOf(SwatDBTestNoteWrapper::class, $products[1]->notes);
        $this->assertSame(['crisp', 'sweet'], $products[1]->notes->getPropertyValues('body'));
        $this->assertCount(0, $products[2]->notes);
        $this->assertSame(['orange'], $products[3]->notes->getPropertyValues('body'));
    }

    #[Test]
    public function loadAllSubRecordsetsHonoursWhere(): void
    {
        $products = $this->queryProducts('select * from product where id = 1');

        $products->loadAllSubRecordsets(
            'notes',
            SwatDBTestNoteWrapper::class,
            'product_note',
            'product',
            "body <> 'crisp'",
        );

        $this->assertSame(['sweet'], $products[1]->notes->getPropertyValues('body'));
    }

    #[Test]
    public function loadAllSubRecordsetsHonoursOrderBy(): void
    {
        $products = $this->queryProducts('select * from product where id = 1');

        $products->loadAllSubRecordsets(
            'notes',
            SwatDBTestNoteWrapper::class,
            'product_note',
            'product',
            null,
            'body desc',
        );

        $this->assertSame(['sweet', 'crisp'], $products[1]->notes->getPropertyValues('body'));
    }

    #[Test]
    public function loadAllSubRecordsetsOnEmptyRecordsetReturnsEmptyWrapper(): void
    {
        $products = $this->queryProducts('select * from product where false');

        $notes = $products->loadAllSubRecordsets(
            'notes',
            SwatDBTestNoteWrapper::class,
            'product_note',
            'product',
        );

        $this->assertInstanceOf(SwatDBTestNoteWrapper::class, $notes);
        $this->assertCount(0, $notes);
    }

    #[Test]
    public function loadAllSubRecordsetsRequiresIndexField(): void
    {
        $products = SwatDB::query(
            $this->db,
            'select * from product',
            SwatDBTestUnindexedProductWrapper::class,
        );

        $this->expectException(SwatDBException::class);

        $products->loadAllSubRecordsets('notes', SwatDBTestNoteWrapper::class, 'product_note', 'product');
    }

    #[Test]
    public function loadedSubRecordsetsCanBeSaved(): void
    {
        $products = $this->queryProducts('select * from product where id in (1, 3) order by id');
        $products->loadAllSubRecordsets('notes', SwatDBTestNoteWrapper::class, 'product_note', 'product');

        $products[3]->notes->getFirst()->body = 'bright orange';
        $products->save();

        $this->assertSame('bright orange', $this->fetchValue('select body from product_note where id = 3'));
    }

    #[Test]
    public function duplicateCanBeSavedAsNewRows(): void
    {
        $products = $this->queryProducts('select * from product where category = 1 order by id');

        $copies = $products->duplicate();
        $copies->save();

        $this->assertSame([6, 7], $copies->getIndexes());
        $this->assertSame(2, $this->countRows('product', "title = 'Apple'"));
        $this->assertSame(2, $this->countRows('product', "title = 'Banana'"));
    }

    private function queryProducts(string $sql): SwatDBTestProductWrapper
    {
        return SwatDB::query($this->db, $sql, SwatDBTestProductWrapper::class);
    }
}
