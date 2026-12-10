<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * Loading, saving and deleting SwatDBDataObject instances.
 *
 * @internal
 */
#[CoversClass(SwatDBDataObject::class)]
#[Group('database')]
class SwatDBDataObjectPersistenceTest extends SwatDBIntegrationTestCase
{
    protected function tearDown(): void
    {
        SwatDBTestProduct::$cache_namespaces = ['product'];

        parent::tearDown();
    }

    // {{{ load()

    #[Test]
    public function loadPopulatesPropertiesWithTypedValues(): void
    {
        $product = $this->loadProduct(1);

        $this->assertSame(1, $product->id);
        $this->assertSame('Apple', $product->title);
        $this->assertSame('1.25', $product->price);
        $this->assertTrue($product->enabled);
        $this->assertSame(0.2, $product->weight);
        $this->assertSame('APL', $product->getSku());
    }

    #[Test]
    public function loadConvertsDatePropertiesToSwatDate(): void
    {
        $product = $this->loadProduct(1);

        $this->assertInstanceOf(SwatDate::class, $product->createdate);
        $this->assertSame('2024-01-02 03:04:05', $product->createdate->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function loadLeavesNullDatesAsNull(): void
    {
        $this->assertNull($this->loadProduct(2)->createdate);
    }

    #[Test]
    public function loadPopulatesInternalProperties(): void
    {
        $product = $this->loadProduct(4);

        $this->assertSame(3, $product->getInternalValue('category'));
    }

    #[Test]
    public function loadReturnsFalseForMissingRow(): void
    {
        $product = new SwatDBTestProduct();
        $product->setDatabase($this->db);

        $this->assertFalse($product->load(999));
        $this->assertNull($product->id);
    }

    #[Test]
    public function loadedObjectIsNotModified(): void
    {
        $product = $this->loadProduct(1);

        $this->assertFalse($product->isModified());
        $this->assertSame([], $product->getModifiedProperties());
    }

    #[Test]
    public function loadWithoutDatabaseThrows(): void
    {
        $this->expectException(SwatDBNoDatabaseException::class);

        (new SwatDBTestProduct())->load(1);
    }

    // }}}
    // {{{ sub-data-objects

    #[Test]
    public function internalPropertyAutoloadsSubDataObject(): void
    {
        $product = $this->loadProduct(4);

        $category = $product->category;

        $this->assertInstanceOf(SwatDBTestCategory::class, $category);
        $this->assertSame('Citrus', $category->title);
        $this->assertSame('Fruit', $category->parent->title);
        $this->assertNull($category->parent->parent);
    }

    #[Test]
    public function internalPropertyAutoloadIsCached(): void
    {
        $product = $this->loadProduct(1);

        $this->assertSame($product->category, $product->category);
    }

    #[Test]
    public function nullInternalPropertyReturnsNull(): void
    {
        $this->assertNull($this->loadProduct(5)->category);
    }

    #[Test]
    public function loaderMethodLoadsSubRecordset(): void
    {
        $product = $this->loadProduct(1);

        $tags = $product->tags;

        $this->assertInstanceOf(SwatDBTestTagWrapper::class, $tags);
        $this->assertSame([1, 3], $tags->getIndexes());
        $this->assertSame($tags, $product->tags, 'loader result should be cached');
    }

    #[Test]
    public function loaderMethodWithoutDatabaseThrows(): void
    {
        $product = new SwatDBTestProduct(['id' => 1]);

        $this->expectException(SwatDBNoDatabaseException::class);

        $product->tags;
    }

    #[Test]
    public function subDataObjectsReceiveTheDatabase(): void
    {
        $product = $this->loadProduct(1);

        // only works if the loaded category got the database connection
        $this->assertSame([1, 2], $product->category->products->getIndexes());
    }

    // }}}
    // {{{ save() - insert

    #[Test]
    public function saveInsertsNewObjectAndAssignsId(): void
    {
        $product = new SwatDBTestProduct();
        $product->setDatabase($this->db);
        $product->title = 'Kiwi';
        $product->price = 2.5;
        $product->enabled = false;
        $product->weight = 0.1;
        $product->save();

        $this->assertSame(6, $product->id);
        $this->assertSame(
            [
                'title'    => 'Kiwi',
                'price'    => '2.50',
                'enabled'  => false,
                'category' => null,
            ],
            $this->fetchRow('select title, price, enabled, category from product where id = 6'),
        );
        $this->assertSame(0.1, (float) $this->fetchValue('select weight from product where id = 6'));
    }

    #[Test]
    public function saveInsertsDateAndProtectedProperties(): void
    {
        $product = new SwatDBTestProduct();
        $product->setDatabase($this->db);
        $product->title = 'Dated';
        $product->createdate = new SwatDate('2023-04-05 06:07:08');
        $product->sku = 'dtd'; // @phpstan-ignore property.protected
        $product->save();

        $this->assertSame(
            ['createdate' => '2023-04-05 06:07:08', 'sku' => 'DTD'],
            $this->fetchRow('select createdate, sku from product where id = ?', [$product->id]),
        );
    }

    #[Test]
    public function saveInsertsInternalPropertyValue(): void
    {
        $product = new SwatDBTestProduct();
        $product->setDatabase($this->db);
        $product->title = 'Grapefruit';
        $product->category = 3;
        $product->save();

        $this->assertSame(3, $this->fetchValue('select category from product where id = ?', [$product->id]));
    }

    #[Test]
    public function saveInsertsInternalPropertyFromSubDataObject(): void
    {
        $category = new SwatDBTestCategory();
        $category->setDatabase($this->db);
        $category->load(2);

        $product = new SwatDBTestProduct();
        $product->setDatabase($this->db);
        $product->title = 'Potato';
        $product->category = $category;
        $product->save();

        $this->assertSame(2, $this->fetchValue('select category from product where id = ?', [$product->id]));
    }

    #[Test]
    public function savedObjectIsNoLongerModified(): void
    {
        $product = new SwatDBTestProduct();
        $product->setDatabase($this->db);
        $product->title = 'Kiwi';
        $this->assertTrue($product->isModified());

        $product->save();

        $this->assertFalse($product->isModified());
    }

    #[Test]
    public function saveRunsSaverMethodsAfterInsert(): void
    {
        $note = new SwatDBTestNote();
        $note->body = 'fuzzy';

        $product = new SwatDBTestProduct();
        $product->setDatabase($this->db);
        $product->title = 'Kiwi';
        $product->notes = new SwatDBTestNoteWrapper();
        $product->notes->add($note);
        $product->save();

        $this->assertSame(
            [['product' => $product->id, 'body' => 'fuzzy']],
            $this->fetchAll('select product, body from product_note where id = ?', [$note->id]),
        );
    }

    #[Test]
    public function saveOfBindingObjectWithoutIdFieldInserts(): void
    {
        $binding = new SwatDBTestProductTagBinding();
        $binding->setDatabase($this->db);
        $binding->product = 5;
        $binding->tag = 1;
        $binding->save();

        $this->assertSame(1, $this->countRows('product_tag_binding', 'product = 5 and tag = 1'));
    }

    // }}}
    // {{{ save() - update

    #[Test]
    public function saveUpdatesModifiedProperties(): void
    {
        $product = $this->loadProduct(1);
        $product->title = 'Pink Lady';
        $product->enabled = false;
        $product->save();

        $this->assertSame(
            ['title' => 'Pink Lady', 'enabled' => false, 'price' => '1.25'],
            $this->fetchRow('select title, enabled, price from product where id = 1'),
        );
    }

    #[Test]
    public function saveOnlyWritesModifiedProperties(): void
    {
        $product = $this->loadProduct(1);

        // concurrent change to a column this object will not touch
        $this->pdo->exec("update product set sku = 'CHANGED' where id = 1");

        $product->title = 'Pink Lady';
        $product->save();

        $this->assertSame(
            ['title' => 'Pink Lady', 'sku' => 'CHANGED'],
            $this->fetchRow('select title, sku from product where id = 1'),
        );
    }

    #[Test]
    public function saveWithoutModificationsWritesNothing(): void
    {
        $product = $this->loadProduct(1);

        $this->pdo->exec("update product set title = 'CHANGED' where id = 1");

        $product->save();

        $this->assertSame('CHANGED', $this->fetchValue('select title from product where id = 1'));
    }

    #[Test]
    public function saveCanSetValuesToNull(): void
    {
        $product = $this->loadProduct(1);
        $product->price = null;
        $product->createdate = null;
        $product->category = null;
        $product->save();

        $this->assertSame(
            ['price' => null, 'createdate' => null, 'category' => null],
            $this->fetchRow('select price, createdate, category from product where id = 1'),
        );
    }

    #[Test]
    public function saveUpdatesModifiedDate(): void
    {
        $product = $this->loadProduct(1);
        $product->createdate->addDays(1);
        $product->save();

        $this->assertSame(
            '2024-01-03 03:04:05',
            $this->fetchValue('select createdate from product where id = 1'),
        );
    }

    #[Test]
    public function saveRunsSaverMethodsOnUpdate(): void
    {
        $product = $this->loadProduct(1);
        $product->notes->getFirst()->body = 'very crisp';

        $note = new SwatDBTestNote();
        $note->body = 'red';
        $product->notes->add($note);

        $product->save();

        $this->assertSame(
            ['very crisp', 'sweet', 'red'],
            $this->fetchColumn('select body from product_note where product = 1 order by id'),
        );
    }

    #[Test]
    public function saveFailureRollsBackAndKeepsObjectModified(): void
    {
        $product = $this->loadProduct(1);
        $product->title = 'Bad';
        $product->category = 999; // FK violation

        try {
            $product->save();
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException) {
        }

        $this->assertSame('Apple', $this->fetchValue('select title from product where id = 1'));
        $this->assertFalse($this->inTransaction(), 'transaction left open');
        $this->assertTrue($product->isModified());

        // can be fixed and saved again
        $product->category = 2;
        $product->save();

        $this->assertSame(
            ['title' => 'Bad', 'category' => 2],
            $this->fetchRow('select title, category from product where id = 1'),
        );
    }

    #[Test]
    public function saveFailureInSaverMethodRollsBackEverything(): void
    {
        $product = $this->loadProduct(1);
        $product->title = 'Changed';
        $product->notes->getFirst()->body = 'changed';
        $product->notes->getFirst()->setTable('no_such_table');

        try {
            $product->save();
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException) {
        }

        $this->assertSame('Apple', $this->fetchValue('select title from product where id = 1'));
    }

    #[Test]
    public function saveInsideOuterTransactionCanBeRolledBack(): void
    {
        $transaction = new SwatDBTransaction($this->db);

        $product = $this->loadProduct(1);
        $product->title = 'Rolled back';
        $product->save();

        $transaction->rollback();

        $this->assertSame('Apple', $this->fetchValue('select title from product where id = 1'));
    }

    #[Test]
    public function saveWithoutDatabaseThrows(): void
    {
        $product = new SwatDBTestProduct();
        $product->title = 'Nope';

        $this->expectException(SwatDBNoDatabaseException::class);

        $product->save();
    }

    #[Test]
    public function saveOfReadOnlyObjectThrows(): void
    {
        $products = SwatDB::query(
            $this->db,
            'select * from product where id = 1',
            (new SwatDBTestProductWrapper())->setOptions('read_only', true),
        );

        $this->expectException(SwatDBException::class);

        $products[1]->save();
    }

    #[Test]
    public function saveFlushesCacheNamespaces(): void
    {
        SwatDBTestProduct::$cache_namespaces = ['product', 'product', 'catalog'];

        $cache = new SwatDBTestFlushableCache();
        $product = $this->loadProduct(1);
        $product->setFlushableCache($cache);
        $product->title = 'Flushed';
        $product->save();

        $this->assertSame(['product', 'catalog'], $cache->flushed);
    }

    #[Test]
    public function saveWithoutModificationsDoesNotFlushCache(): void
    {
        $cache = new SwatDBTestFlushableCache();
        $product = $this->loadProduct(1);
        $product->setFlushableCache($cache);
        $product->save();

        $this->assertSame([], $cache->flushed);
    }

    // }}}
    // {{{ autosaved internal properties

    #[Test]
    public function autosaveInternalPropertyInsertsNewSubDataObjectFirst(): void
    {
        $category = new SwatDBTestCategory();
        $category->title = 'Berries';

        $product = new SwatDBTestAutosaveProduct();
        $product->setDatabase($this->db);
        $product->title = 'Strawberry';
        $product->category = $category;
        $product->save();

        $this->assertSame(4, $category->id);
        $this->assertSame(
            4,
            $this->fetchValue('select category from product where id = ?', [$product->id]),
        );
        $this->assertSame('Berries', $this->fetchValue('select title from category where id = 4'));
    }

    #[Test]
    public function autosaveInternalPropertySavesModifiedSubDataObject(): void
    {
        $product = new SwatDBTestAutosaveProduct();
        $product->setDatabase($this->db);
        $product->load(1);

        $product->category->title = 'Pomes';

        $this->assertTrue($product->isModified(), 'autosave sub-object changes mark parent modified');

        $product->save();

        $this->assertSame('Pomes', $this->fetchValue('select title from category where id = 1'));
        $this->assertFalse($product->isModified());
    }

    #[Test]
    public function autosaveInternalPropertyIsDuplicated(): void
    {
        $product = new SwatDBTestAutosaveProduct();
        $product->setDatabase($this->db);
        $product->load(1);
        $category = $product->category;

        $copy = $product->duplicate();
        $copy->save();

        $this->assertNotSame($category, $copy->category);
        $this->assertSame(4, $copy->category->id);
        $this->assertSame(
            ['title' => 'Fruit', 'parent' => null],
            $this->fetchRow('select title, parent from category where id = 4'),
        );
        $this->assertSame(4, $this->fetchValue('select category from product where id = ?', [$copy->id]));
    }

    // }}}
    // {{{ duplicate()

    #[Test]
    public function duplicateCanBeSavedAsNewRow(): void
    {
        $product = $this->loadProduct(1);

        $copy = $product->duplicate();
        $copy->save();

        $this->assertSame(6, $copy->id);
        $this->assertSame(
            ['title' => 'Apple', 'price' => '1.25', 'category' => 1, 'sku' => 'APL'],
            $this->fetchRow('select title, price, category, sku from product where id = 6'),
        );
    }

    // }}}
    // {{{ delete()

    #[Test]
    public function deleteRemovesRow(): void
    {
        $product = $this->loadProduct(2);
        $product->delete();

        $this->assertSame(0, $this->countRows('product', 'id = 2'));
        $this->assertSame(4, $this->countRows('product'));
    }

    #[Test]
    public function deleteOfUnsavedObjectIsANoop(): void
    {
        $product = new SwatDBTestProduct();
        $product->setDatabase($this->db);
        $product->delete();

        $this->assertSame(5, $this->countRows('product'));
    }

    #[Test]
    public function deleteOfObjectWithoutIdFieldIsANoop(): void
    {
        $binding = new SwatDBTestProductTagBinding(['product' => 1, 'tag' => 1]);
        $binding->setDatabase($this->db);
        $binding->delete();

        $this->assertSame(1, $this->countRows('product_tag_binding', 'product = 1 and tag = 1'));
    }

    #[Test]
    public function deleteFlushesCacheNamespaces(): void
    {
        $cache = new SwatDBTestFlushableCache();
        $product = $this->loadProduct(2);
        $product->setFlushableCache($cache);
        $product->delete();

        $this->assertSame(['product'], $cache->flushed);
    }

    #[Test]
    public function deleteWithoutDatabaseThrows(): void
    {
        $this->expectException(SwatDBNoDatabaseException::class);

        (new SwatDBTestProduct(['id' => 1]))->delete();
    }

    #[Test]
    public function deleteOfReadOnlyObjectThrows(): void
    {
        $product = new SwatDBTestProduct(['id' => 1], true);
        $product->setDatabase($this->db);

        $this->expectException(SwatDBException::class);

        $product->delete();
    }

    #[Test]
    public function deleteFailureRollsBack(): void
    {
        $product = $this->loadProduct(1);
        $product->setTable('no_such_table');

        try {
            $product->delete();
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException) {
        }

        $this->assertFalse($this->inTransaction(), 'transaction left open');
        $this->assertSame(1, $this->countRows('product', 'id = 1'));
    }

    // }}}

    private function loadProduct(int $id): SwatDBTestProduct
    {
        $product = new SwatDBTestProduct();
        $product->setDatabase($this->db);
        $this->assertTrue($product->load($id), "product {$id} should load");

        return $product;
    }
}
