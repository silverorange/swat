<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * In-memory behaviour of SwatDBRecordsetWrapper (no database needed).
 *
 * @internal
 */
#[CoversClass(SwatDBRecordsetWrapper::class)]
#[CoversClass(SwatDBDefaultRecordsetWrapper::class)]
class SwatDBRecordsetWrapperTest extends TestCase
{
    #[Test]
    public function newWrapperIsEmpty(): void
    {
        $products = new SwatDBTestProductWrapper();

        $this->assertCount(0, $products);
        $this->assertSame(0, $products->getCount());
        $this->assertNull($products->getFirst());
        $this->assertNull($products->getLast());
        $this->assertSame([], $products->getArray());
        $this->assertSame([], $products->getIndexes());
        $this->assertFalse($products->isModified());
    }

    #[Test]
    public function implementsExpectedInterfaces(): void
    {
        $products = new SwatDBTestProductWrapper();

        $this->assertInstanceOf(SwatTableModel::class, $products);
        $this->assertInstanceOf(Countable::class, $products);
        $this->assertInstanceOf(Iterator::class, $products);
        $this->assertInstanceOf(ArrayAccess::class, $products);
        $this->assertInstanceOf(SwatDBRecordable::class, $products);
    }

    #[Test]
    public function firstAndLast(): void
    {
        $products = $this->createProducts();

        $this->assertSame('Apple', $products->getFirst()->title);
        $this->assertSame('Carrot', $products->getLast()->title);
    }

    #[Test]
    public function addedRecordsAreIndexedByIndexField(): void
    {
        $products = $this->createProducts();

        $this->assertSame([1, 2, 3], $products->getIndexes());
        $this->assertTrue(isset($products[2]));
        $this->assertFalse(isset($products[0]));
        $this->assertSame('Banana', $products[2]->title);
        $this->assertSame('Banana', $products->getByIndex(2)->title);
        $this->assertNull($products->getByIndex(99));
    }

    #[Test]
    public function recordsWithoutIndexValueAreIterableButNotIndexed(): void
    {
        $products = $this->createProducts();
        $products->add(new SwatDBTestProduct(['title' => 'New']));

        $this->assertCount(4, $products);
        $this->assertSame([1, 2, 3], $products->getIndexes());
        $this->assertSame('New', $products->getLast()->title);
    }

    #[Test]
    public function arrayAppendAddsRecord(): void
    {
        $products = new SwatDBTestProductWrapper();
        $products[] = new SwatDBTestProduct(['id' => 5, 'title' => 'Five']);

        $this->assertSame('Five', $products[5]->title);
    }

    #[Test]
    public function gettingMissingOffsetThrows(): void
    {
        $this->expectException(OutOfBoundsException::class);

        $this->createProducts()[99];
    }

    #[Test]
    public function addingWrongClassThrows(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->createProducts()[] = new SwatDBTestTag(['id' => 1]);
    }

    #[Test]
    public function defaultWrapperAcceptsAnyObject(): void
    {
        $rows = new SwatDBDefaultRecordsetWrapper();
        $rows[] = (object) ['id' => 1];
        $rows[] = new SwatDBTestTag(['id' => 2]);

        $this->assertCount(2, $rows);
        $this->assertSame(1, $rows[0]->id);
    }

    #[Test]
    public function replacingIndexedRecordKeepsReplacementOwnIndexValue(): void
    {
        $products = $this->createProducts();
        $replacement = new SwatDBTestProduct(['title' => 'Blueberry']);

        $products[2] = $replacement;

        $this->assertNull($replacement->id, 'replacement is not given the original id');
        $this->assertSame($replacement, $products[2]);
        $this->assertCount(3, $products);
        $this->assertTrue($products->isModified(), 'replaced record is queued for deletion');
    }

    #[Test]
    public function replacingMissingOffsetThrows(): void
    {
        $this->expectException(OutOfBoundsException::class);

        $products = $this->createProducts();
        $products[99] = new SwatDBTestProduct();
    }

    #[Test]
    public function replacingRecordWithItselfIsNotAModification(): void
    {
        $products = $this->createProducts();
        $products[2] = $products[2];

        $this->assertFalse($products->isModified());
    }

    #[Test]
    public function reindexPicksUpNewIndexValues(): void
    {
        $products = $this->createProducts();
        $new = new SwatDBTestProduct(['title' => 'New']);
        $products->add($new);
        $new->id = 10;

        $this->assertFalse(isset($products[10]));

        $products->reindex();

        $this->assertSame($new, $products[10]);
    }

    #[Test]
    public function getIndexesRequiresIndexField(): void
    {
        $this->expectException(SwatDBException::class);

        (new SwatDBTestUnindexedProductWrapper())->getIndexes();
    }

    #[Test]
    public function unindexedRecordsetUsesOrdinalOffsets(): void
    {
        $products = $this->createProducts(SwatDBTestUnindexedProductWrapper::class);

        $this->assertSame('Apple', $products[0]->title);
        $this->assertSame('Carrot', $products[2]->title);
        $this->assertFalse(isset($products[3]));
    }

    #[Test]
    public function unsettingOrdinalOffsetReindexes(): void
    {
        $products = $this->createProducts(SwatDBTestUnindexedProductWrapper::class);

        unset($products[0]);

        $this->assertCount(2, $products);
        $this->assertSame('Banana', $products[0]->title);
    }

    #[Test]
    public function replacingOrdinalOffset(): void
    {
        $products = $this->createProducts(SwatDBTestUnindexedProductWrapper::class);
        $products[1] = new SwatDBTestProduct(['title' => 'Blueberry']);

        $this->assertSame(['Apple', 'Blueberry', 'Carrot'], $products->getPropertyValues('title'));
    }

    #[Test]
    public function iterationKeysAreIndexValues(): void
    {
        $titles = [];
        foreach ($this->createProducts() as $key => $product) {
            $titles[$key] = $product->title;
        }

        $this->assertSame([1 => 'Apple', 2 => 'Banana', 3 => 'Carrot'], $titles);
    }

    #[Test]
    public function iterationKeysAreOrdinalWithoutIndexField(): void
    {
        $keys = [];
        foreach ($this->createProducts(SwatDBTestUnindexedProductWrapper::class) as $key => $product) {
            $keys[] = $key;
        }

        $this->assertSame([0, 1, 2], $keys);
    }

    #[Test]
    public function iterationIsRepeatable(): void
    {
        $products = $this->createProducts();

        $this->assertCount(3, iterator_to_array($products));
        $this->assertCount(3, iterator_to_array($products));
    }

    #[Test]
    public function removingCurrentRecordDuringIterationDoesNotSkipRecords(): void
    {
        $products = $this->createProducts();

        $seen = [];
        foreach ($products as $product) {
            $seen[] = $product->title;
            if ($product->title === 'Banana') {
                $products->remove($product);
            }
        }

        $this->assertSame(['Apple', 'Banana', 'Carrot'], $seen);
        $this->assertSame([1, 3], $products->getIndexes());
    }

    #[Test]
    public function removeRemovesRecord(): void
    {
        $products = $this->createProducts();
        $products->remove($products[2]);

        $this->assertCount(2, $products);
        $this->assertSame([1, 3], $products->getIndexes());
        $this->assertSame(['Apple', 'Carrot'], $products->getPropertyValues('title'));
        $this->assertTrue($products->isModified());
    }

    #[Test]
    public function removeOfUnknownRecordDoesNothing(): void
    {
        $products = $this->createProducts();
        $products->remove(new SwatDBTestProduct(['id' => 2]));

        $this->assertCount(3, $products);
        $this->assertFalse($products->isModified());
    }

    #[Test]
    public function removeByIndex(): void
    {
        $products = $this->createProducts();
        $products->removeByIndex(1);
        unset($products[3], $products[99]);

        $this->assertSame([2], $products->getIndexes());
        $this->assertSame(['Banana'], $products->getPropertyValues('title'));
    }

    #[Test]
    public function removeAll(): void
    {
        $products = $this->createProducts();
        $products->removeAll();

        $this->assertCount(0, $products);
        $this->assertSame([], $products->getIndexes());
        $this->assertTrue($products->isModified());
    }

    #[Test]
    public function readdingRemovedRecordCancelsRemoval(): void
    {
        $products = $this->createProducts();
        $banana = $products[2];

        $products->remove($banana);
        $products->add($banana);

        $this->assertFalse($products->isModified());
    }

    #[Test]
    public function modifiedRecordMarksRecordsetModified(): void
    {
        $products = $this->createProducts();
        $products[3]->title = 'Changed';

        $this->assertTrue($products->isModified());
    }

    #[Test]
    public function getPropertyValues(): void
    {
        $this->assertSame([1, 2, 3], $this->createProducts()->getPropertyValues('id'));
        $this->assertSame([], (new SwatDBTestProductWrapper())->getPropertyValues('id'));
    }

    #[Test]
    public function getPropertyValuesThrowsForUnknownProperty(): void
    {
        $this->expectException(SwatDBException::class);

        $this->createProducts()->getPropertyValues('nope');
    }

    #[Test]
    public function getInternalValues(): void
    {
        $this->assertSame([1, 1, 2], $this->createProducts()->getInternalValues('category'));
    }

    #[Test]
    public function getInternalValuesThrowsForUnknownProperty(): void
    {
        $this->expectException(SwatDBException::class);

        $this->createProducts()->getInternalValues('title');
    }

    #[Test]
    public function attachSubDataObjects(): void
    {
        $products = $this->createProducts();

        $categories = new SwatDBTestCategoryWrapper();
        $categories->add(new SwatDBTestCategory(['id' => 1, 'title' => 'Fruit']));

        $products->attachSubDataObjects('category', $categories);

        $this->assertSame($categories[1], $products[1]->category);
        $this->assertSame($categories[1], $products[2]->category);
    }

    #[Test]
    public function attachSubDataObjectsRequiresIndexedSubRecordset(): void
    {
        $this->expectException(SwatDBException::class);

        $this->createProducts()->attachSubDataObjects(
            'category',
            new SwatDBTestUnindexedProductWrapper(),
        );
    }

    #[Test]
    public function attachSubRecordsetDistributesRecords(): void
    {
        $products = $this->createProducts();
        $products->setDatabase($this->createStub(MDB2_Driver_Common::class));

        $notes = new SwatDBTestNoteWrapper();
        $notes->add(new SwatDBTestNote(['id' => 1, 'product' => 1, 'body' => 'a']));
        $notes->add(new SwatDBTestNote(['id' => 2, 'product' => 1, 'body' => 'b']));
        $notes->add(new SwatDBTestNote(['id' => 3, 'product' => 3, 'body' => 'c']));
        $notes->add(new SwatDBTestNote(['id' => 4, 'product' => 99, 'body' => 'ignored']));

        $result = $products->attachSubRecordset('notes', SwatDBTestNoteWrapper::class, 'product', $notes);

        $this->assertSame($notes, $result);
        $this->assertSame(['a', 'b'], $products[1]->notes->getPropertyValues('body'));
        $this->assertCount(0, $products[2]->notes);
        $this->assertSame(['c'], $products[3]->notes->getPropertyValues('body'));
    }

    #[Test]
    public function attachSubRecordsetRequiresDatabase(): void
    {
        $this->expectException(SwatDBNoDatabaseException::class);

        $this->createProducts()->attachSubRecordset(
            'notes',
            SwatDBTestNoteWrapper::class,
            'product',
            new SwatDBTestNoteWrapper(),
        );
    }

    #[Test]
    public function optionsCanBeSetAndRead(): void
    {
        $products = new SwatDBTestProductWrapper(null, ['read_only' => true]);
        $result = $products->setOptions('custom', 'value');

        $this->assertSame($products, $result);
        $this->assertTrue($products->getOption('read_only'));
        $this->assertSame('value', $products->getOption('custom'));
        $this->assertSame('default', $products->getOption('missing', 'default'));
    }

    #[Test]
    public function existingOptionsAreNotOverridden(): void
    {
        // Current behaviour, contrary to the docblock ("new options override
        // existing options"): array_merge() keeps the existing value.
        $products = new SwatDBTestProductWrapper(null, ['read_only' => true]);
        $products->setOptions('read_only', false);

        $this->assertTrue($products->getOption('read_only'));
    }

    #[Test]
    public function setOptionsRejectsInvalidArgument(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new SwatDBTestProductWrapper())->setOptions(1);
    }

    #[Test]
    public function copyEmptyKeepsConfiguration(): void
    {
        $products = $this->createProducts();
        $products->setOptions('read_only', true);

        $copy = $products->copyEmpty();

        $this->assertInstanceOf(SwatDBTestProductWrapper::class, $copy);
        $this->assertCount(0, $copy);
        $this->assertTrue($copy->getOption('read_only'));
    }

    #[Test]
    public function duplicateDuplicatesRecords(): void
    {
        $products = $this->createProducts();
        $products->setDatabase($this->createStub(MDB2_Driver_Common::class));

        $copy = $products->duplicate();

        $this->assertInstanceOf(SwatDBTestProductWrapper::class, $copy);
        $this->assertSame(['Apple', 'Banana', 'Carrot'], $copy->getPropertyValues('title'));
        $this->assertNotSame($products->getFirst(), $copy->getFirst());
        $this->assertNull($copy->getFirst()->id);
    }

    #[Test]
    public function serializationRoundTrip(): void
    {
        $products = $this->createProducts();
        $products[1]->title = 'Changed';

        $copy = unserialize(serialize($products));

        $this->assertInstanceOf(SwatDBTestProductWrapper::class, $copy);
        $this->assertSame([1, 2, 3], $copy->getIndexes());
        $this->assertSame('Changed', $copy[1]->title);
        $this->assertSame($copy[1], $copy->getFirst(), 'index and list share instances');
        $this->assertTrue($copy->isModified());
    }

    #[Test]
    public function marshallRoundTrip(): void
    {
        $products = $this->createProducts();
        $products->setOptions('custom', 'x');

        $copy = new SwatDBTestProductWrapper();
        $copy->unmarshall($products->marshall());

        $this->assertSame([1, 2, 3], $copy->getIndexes());
        $this->assertSame(['Apple', 'Banana', 'Carrot'], $copy->getPropertyValues('title'));
        $this->assertSame('x', $copy->getOption('custom'));
    }

    #[Test]
    public function setDatabasePropagatesToRecords(): void
    {
        $db = $this->createStub(MDB2_Driver_Common::class);
        $products = $this->createProducts();

        $products->setDatabase($db);
        $products->add(new SwatDBTestProduct(['id' => 4]));

        foreach ($products as $product) {
            $this->assertSame($db, (new ReflectionProperty($product, 'db'))->getValue($product));
        }
    }

    #[Test]
    public function setFlushableCachePropagatesToRecords(): void
    {
        $cache = new SwatDBTestFlushableCache();
        $products = $this->createProducts();

        $products->setFlushableCache($cache);
        $products[2]->flushCacheNamespaces(['x']);

        $this->assertSame(['x'], $cache->flushed);
    }

    #[Test]
    public function saveWithoutDatabaseThrows(): void
    {
        $this->expectException(SwatDBNoDatabaseException::class);

        $this->createProducts()->save();
    }

    #[Test]
    public function loadRequiresArray(): void
    {
        $this->expectException(SwatInvalidTypeException::class);

        (new SwatDBTestProductWrapper())->load(1);
    }

    #[Test]
    public function loadAllSubRecordsetsRequiresDatabase(): void
    {
        $this->expectException(SwatDBNoDatabaseException::class);

        $this->createProducts()->loadAllSubRecordsets('notes', SwatDBTestNoteWrapper::class, 'product_note', 'product');
    }

    #[Test]
    public function iteratingStringIndexedRecordsYieldsStringKeys(): void
    {
        $products = new class extends SwatDBTestProductWrapper {
            protected function init()
            {
                parent::init();
                $this->index_field = 'title';
            }
        };
        $products->add(new SwatDBTestProduct(['id' => 1, 'title' => 'apple']));
        $products->add(new SwatDBTestProduct(['id' => 2, 'title' => 'banana']));

        $keys = [];
        foreach ($products as $key => $product) {
            $keys[] = $key;
        }

        $this->assertSame(['apple', 'banana'], $keys);
    }

    /**
     * @template T of SwatDBRecordsetWrapper
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function createProducts(string $class = SwatDBTestProductWrapper::class): SwatDBRecordsetWrapper
    {
        $products = new $class();
        $products->add(new SwatDBTestProduct(['id' => 1, 'title' => 'Apple', 'category' => 1]));
        $products->add(new SwatDBTestProduct(['id' => 2, 'title' => 'Banana', 'category' => 1]));
        $products->add(new SwatDBTestProduct(['id' => 3, 'title' => 'Carrot', 'category' => 2]));

        return $products;
    }
}
