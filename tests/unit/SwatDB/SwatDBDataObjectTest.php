<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * In-memory behaviour of SwatDBDataObject (no database needed).
 *
 * @internal
 */
#[CoversClass(SwatDBDataObject::class)]
class SwatDBDataObjectTest extends TestCase
{
    // {{{ construction

    #[Test]
    public function constructsFromArray(): void
    {
        $product = new SwatDBTestProduct(['id' => 1, 'title' => 'Apple', 'category' => 3]);

        $this->assertSame(1, $product->id);
        $this->assertSame('Apple', $product->title);
        $this->assertSame(3, $product->getInternalValue('category'));
    }

    #[Test]
    public function constructsFromObject(): void
    {
        $product = new SwatDBTestProduct((object) ['id' => 2, 'title' => 'Banana']);

        $this->assertSame(2, $product->id);
        $this->assertSame('Banana', $product->title);
    }

    #[Test]
    public function ignoresUnknownRowFields(): void
    {
        $product = new SwatDBTestProduct(['id' => 1, 'unknown' => 'x']);

        $this->assertFalse(isset($product->unknown));
    }

    #[Test]
    public function convertsDatePropertiesToSwatDate(): void
    {
        $product = new SwatDBTestProduct(['createdate' => '2024-01-02 03:04:05']);

        $this->assertInstanceOf(SwatDate::class, $product->createdate);
        $this->assertSame('2024-01-02 03:04:05', $product->createdate->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function setsProtectedPropertiesFromRowWithoutSetter(): void
    {
        // the setter would upper-case the value
        $product = new SwatDBTestProduct(['sku' => 'lower']);

        $this->assertSame('lower', $product->sku); // @phpstan-ignore property.protected
    }

    #[Test]
    public function nullRowValuesOverwriteExistingValues(): void
    {
        $product = new SwatDBTestProduct(['title' => 'Apple', 'category' => 1]);
        $method = new ReflectionMethod($product, 'initFromRow');
        $method->invoke($product, ['title' => null, 'category' => null]);

        $this->assertNull($product->title);

        // ...but null internal values do not
        $this->assertSame(1, $product->getInternalValue('category'));
    }

    #[Test]
    public function newObjectIsNotModified(): void
    {
        $this->assertFalse((new SwatDBTestProduct())->isModified());
        $this->assertFalse((new SwatDBTestProduct(['id' => 1]))->isModified());
    }

    // }}}
    // {{{ modification tracking

    #[Test]
    public function changingPublicPropertyMarksModified(): void
    {
        $product = new SwatDBTestProduct(['id' => 1, 'title' => 'Apple']);
        $product->title = 'Pear';

        $this->assertTrue($product->isModified());
        $this->assertSame(['title' => 'Pear'], $product->getModifiedProperties());
    }

    #[Test]
    public function settingSameValueIsNotAModification(): void
    {
        $product = new SwatDBTestProduct(['id' => 1, 'title' => 'Apple']);
        $product->title = 'Apple';

        $this->assertFalse($product->isModified());
    }

    #[Test]
    public function typeChangeIsAModification(): void
    {
        $product = new SwatDBTestProduct(['id' => 1]);
        $product->id = '1';

        $this->assertSame(['id' => '1'], $product->getModifiedProperties());
    }

    #[Test]
    public function changingProtectedPropertyMarksModified(): void
    {
        $product = new SwatDBTestProduct(['sku' => 'ABC']);
        $product->sku = 'def'; // @phpstan-ignore property.protected

        $this->assertSame('DEF', $product->sku); // @phpstan-ignore property.protected
        $this->assertSame(['sku' => 'DEF'], $product->getModifiedProperties());
    }

    #[Test]
    public function changingInternalPropertyMarksModified(): void
    {
        $product = new SwatDBTestProduct(['category' => 1]);
        $product->category = 2;

        $this->assertSame(['category' => 2], $product->getModifiedProperties());
    }

    #[Test]
    public function mutatingDateObjectMarksModified(): void
    {
        $product = new SwatDBTestProduct(['createdate' => '2024-01-02 03:04:05']);
        $product->createdate->addDays(1);

        $this->assertArrayHasKey('createdate', $product->getModifiedProperties());
    }

    #[Test]
    public function modifiedSubRecordsetWithSaverMarksModified(): void
    {
        $note = new SwatDBTestNote(['id' => 1, 'body' => 'a']);
        $notes = new SwatDBTestNoteWrapper();
        $notes->add($note);

        $product = new SwatDBTestProduct(['id' => 1]);
        $product->notes = $notes;
        $this->assertFalse($product->isModified());

        $note->body = 'b';

        $this->assertTrue($product->isModified());
        $this->assertSame([], $product->getModifiedProperties());
    }

    #[Test]
    public function modifiedSubDataObjectWithoutAutosaveDoesNotMarkModified(): void
    {
        $category = new SwatDBTestCategory(['id' => 1, 'title' => 'Fruit']);
        $product = new SwatDBTestProduct(['id' => 1, 'category' => 1]);
        $product->category = $category;
        $this->assertFalse($product->isModified());

        $category->title = 'Changed';

        $this->assertFalse($product->isModified());
    }

    #[Test]
    public function readOnlyObjectIsNeverModified(): void
    {
        $product = new SwatDBTestProduct(['id' => 1, 'title' => 'Apple'], true);
        $product->title = 'Pear';

        $this->assertFalse($product->isModified());
        $this->assertSame([], $product->getModifiedProperties());
    }

    // }}}
    // {{{ magic property access

    #[Test]
    public function internalPropertyWithoutValueReturnsNull(): void
    {
        $this->assertNull((new SwatDBTestProduct())->category);
    }

    #[Test]
    public function internalPropertyWithValueNeedsDatabaseToAutoload(): void
    {
        $product = new SwatDBTestProduct(['category' => 1]);

        $this->expectException(SwatDBNoDatabaseException::class);

        $product->category;
    }

    #[Test]
    public function settingInternalPropertyToObjectStoresItsId(): void
    {
        $category = new SwatDBTestCategory(['id' => 7]);
        $product = new SwatDBTestProduct();

        $product->category = $category;

        $this->assertSame($category, $product->category);
        $this->assertSame(7, $product->getInternalValue('category'));
    }

    #[Test]
    public function settingInternalPropertyToNullClearsObjectAndValue(): void
    {
        $product = new SwatDBTestProduct();
        $product->category = new SwatDBTestCategory(['id' => 7]);

        $product->category = null;

        $this->assertNull($product->category);
        $this->assertNull($product->getInternalValue('category'));
    }

    #[Test]
    public function settingLoaderPropertyStoresObjectWithoutDatabase(): void
    {
        $tags = new SwatDBTestTagWrapper();
        $product = new SwatDBTestProduct();

        $product->tags = $tags;

        $this->assertSame($tags, $product->tags);
    }

    #[Test]
    public function gettingLoaderPropertyWithoutDatabaseThrows(): void
    {
        $this->expectException(SwatDBNoDatabaseException::class);

        (new SwatDBTestProduct())->tags;
    }

    #[Test]
    public function gettingUnknownPropertyThrows(): void
    {
        $this->expectException(SwatDBException::class);
        $this->expectExceptionMessage("A property named 'nope' does not exist");

        (new SwatDBTestProduct())->nope; // @phpstan-ignore property.notFound
    }

    #[Test]
    public function settingUnknownPropertyThrows(): void
    {
        $product = new SwatDBTestProduct();

        $this->expectException(SwatDBException::class);

        $product->nope = 1; // @phpstan-ignore property.notFound
    }

    #[Test]
    public function issetReflectsMagicProperties(): void
    {
        $product = new SwatDBTestProduct();

        $this->assertTrue(isset($product->category), 'internal property');
        $this->assertTrue(isset($product->tags), 'loader method');
        $this->assertTrue(isset($product->sku), 'protected property'); // @phpstan-ignore property.protected
        $this->assertFalse(isset($product->nope));
    }

    #[Test]
    public function protectedPropertyUsesAccessors(): void
    {
        $product = new SwatDBTestProduct();
        $product->sku = 'abc'; // @phpstan-ignore property.protected

        $this->assertSame('ABC', $product->sku); // @phpstan-ignore property.protected
        $this->assertSame('ABC', $product->getSku());
    }

    // }}}
    // {{{ introspection

    #[Test]
    public function introspectionHelpers(): void
    {
        $product = new SwatDBTestProduct();

        $this->assertTrue($product->hasPublicProperty('title'));
        $this->assertFalse($product->hasPublicProperty('sku'));
        $this->assertFalse($product->hasPublicProperty('category'));
        $this->assertTrue($product->hasDateProperty('createdate'));
        $this->assertFalse($product->hasDateProperty('title'));
        $this->assertTrue($product->hasInternalValue('category'));
        $this->assertFalse($product->hasInternalValue('title'));
    }

    #[Test]
    public function getAttributesReturnsPublicAndProtectedProperties(): void
    {
        $product = new SwatDBTestProduct(['id' => 1, 'title' => 'Apple', 'sku' => 'apl', 'category' => 2]);

        $this->assertSame(
            [
                'id'         => 1,
                'title'      => 'Apple',
                'price'      => null,
                'enabled'    => null,
                'createdate' => null,
                'weight'     => null,
                'sku'        => 'apl',
            ],
            $product->getAttributes(),
        );
    }

    #[Test]
    public function toStringDescribesObject(): void
    {
        $product = new SwatDBTestProduct(['id' => 1, 'title' => 'Apple']);
        $product->title = 'Pear';

        $string = (string) $product;

        $this->assertStringContainsString('SwatDBTestProduct', $string);
        $this->assertStringContainsString('(modified)', $string);
        $this->assertStringContainsString('title = Pear (modified)', $string);
        $this->assertStringContainsString('price = &lt;null&gt;', $string);
    }

    // }}}
    // {{{ duplicate()

    #[Test]
    public function duplicateRequiresDatabase(): void
    {
        // Current behaviour: duplicate() passes the (null) database to the
        // copy, which fails the MDB2_Driver_Common type declaration.
        $this->expectException(TypeError::class);

        (new SwatDBTestProduct(['id' => 1]))->duplicate();
    }

    #[Test]
    public function duplicateCopiesPropertiesExceptId(): void
    {
        $product = new SwatDBTestProduct([
            'id'         => 1,
            'title'      => 'Apple',
            'sku'        => 'APL',
            'category'   => 3,
            'createdate' => '2024-01-02 03:04:05',
        ]);
        $product->setDatabase($this->createStub(MDB2_Driver_Common::class));

        $copy = $product->duplicate();

        $this->assertInstanceOf(SwatDBTestProduct::class, $copy);
        $this->assertNull($copy->id);
        $this->assertSame('Apple', $copy->title);
        $this->assertSame('APL', $copy->sku); // @phpstan-ignore property.protected
        $this->assertSame(3, $copy->getInternalValue('category'));
        $this->assertEquals($product->createdate, $copy->createdate);
        $this->assertTrue($copy->isModified(), 'duplicate should be saveable');
    }

    #[Test]
    public function duplicateDuplicatesSubRecordsetsWithSaver(): void
    {
        $notes = new SwatDBTestNoteWrapper();
        $notes->add(new SwatDBTestNote(['id' => 1, 'body' => 'crisp', 'product' => 1]));

        $product = new SwatDBTestProduct(['id' => 1]);
        $product->setDatabase($this->createStub(MDB2_Driver_Common::class));
        $product->notes = $notes;

        $copy = $product->duplicate();

        $this->assertNotSame($notes, $copy->notes);
        $this->assertCount(1, $copy->notes);
        $this->assertNull($copy->notes->getFirst()->id);
        $this->assertSame('crisp', $copy->notes->getFirst()->body);
    }

    #[Test]
    public function duplicateSharesSubDataObjectsWithoutAutosave(): void
    {
        $category = new SwatDBTestCategory(['id' => 3]);
        $product = new SwatDBTestProduct(['id' => 1]);
        $product->setDatabase($this->createStub(MDB2_Driver_Common::class));
        $product->category = $category;

        $this->assertSame($category, $product->duplicate()->category);
    }

    // }}}
    // {{{ serialisation

    #[Test]
    public function serializationRoundTrip(): void
    {
        $product = new SwatDBTestProduct([
            'id'         => 1,
            'title'      => 'Apple',
            'sku'        => 'APL',
            'category'   => 3,
            'createdate' => '2024-01-02 03:04:05',
        ]);
        $product->title = 'Pear';

        $copy = unserialize(serialize($product));

        $this->assertInstanceOf(SwatDBTestProduct::class, $copy);
        $this->assertSame('Pear', $copy->title);
        $this->assertSame('APL', $copy->sku); // @phpstan-ignore property.protected
        $this->assertSame(3, $copy->getInternalValue('category'));
        $this->assertEquals($product->createdate, $copy->createdate);
        $this->assertSame(['title' => 'Pear'], $copy->getModifiedProperties());
    }

    #[Test]
    public function serializationDropsDatabaseAndSubDataObjects(): void
    {
        $product = new SwatDBTestProduct(['id' => 1, 'category' => 3]);
        $product->setDatabase($this->createStub(MDB2_Driver_Common::class));
        $product->category = new SwatDBTestCategory(['id' => 3]);
        $product->tags = new SwatDBTestTagWrapper();

        $copy = unserialize(serialize($product));

        // no database, so loading the sub-data-object fails
        $this->expectException(SwatDBNoDatabaseException::class);
        $copy->category;
    }

    #[Test]
    public function serializationKeepsSubDataObjectsAfterward(): void
    {
        $category = new SwatDBTestCategory(['id' => 3]);
        $product = new SwatDBTestProduct(['id' => 1]);
        $product->category = $category;

        serialize($product);

        $this->assertSame($category, $product->category);
    }

    #[Test]
    public function marshallRoundTrip(): void
    {
        $product = new SwatDBTestProduct(['id' => 1, 'title' => 'Apple', 'sku' => 'APL', 'category' => 3]);
        $product->title = 'Pear';

        $copy = new SwatDBTestProduct();
        $copy->unmarshall($product->marshall());

        $this->assertSame(1, $copy->id);
        $this->assertSame('Pear', $copy->title);
        $this->assertSame('APL', $copy->sku); // @phpstan-ignore property.protected
        $this->assertSame(3, $copy->getInternalValue('category'));
        $this->assertSame(['title' => 'Pear'], $copy->getModifiedProperties());
    }

    #[Test]
    public function marshallIncludesRequestedSubDataObjects(): void
    {
        $category = new SwatDBTestCategory(['id' => 3, 'title' => 'Citrus', 'parent' => 1]);
        $category->parent = new SwatDBTestCategory(['id' => 1, 'title' => 'Fruit']);

        $notes = new SwatDBTestNoteWrapper();
        $notes->add(new SwatDBTestNote(['id' => 9, 'body' => 'sour']));

        $product = new SwatDBTestProduct(['id' => 4, 'category' => 3]);
        $product->category = $category;
        $product->notes = $notes;

        $data = $product->marshall(['category' => ['parent'], 'notes']);

        $copy = new SwatDBTestProduct();
        $copy->unmarshall($data);

        $this->assertSame('Citrus', $copy->category->title);
        $this->assertSame('Fruit', $copy->category->parent->title);
        $this->assertSame('sour', $copy->notes[9]->body);
    }

    #[Test]
    public function marshallOfUnmarshallableSubDataObjectThrows(): void
    {
        $product = new SwatDBTestProduct(['id' => 1]);
        $product->tags = new ArrayObject();

        $this->expectException(SwatDBMarshallException::class);

        $product->marshall(['tags']);
    }

    // }}}
    // {{{ database plumbing

    #[Test]
    public function setDatabasePropagatesToSubDataObjects(): void
    {
        $db = $this->createStub(MDB2_Driver_Common::class);
        $category = new SwatDBTestCategory(['id' => 3]);
        $product = new SwatDBTestProduct(['id' => 1]);
        $product->category = $category;

        $product->setDatabase($db);

        // setting a sub-data-object later also passes the database along
        $notes = new SwatDBTestNoteWrapper();
        $product->notes = $notes;

        $this->assertSame($db, self::getDb($category));
        $this->assertSame($db, self::getDb($notes));
    }

    #[Test]
    public function setDatabaseHandlesCycles(): void
    {
        $db = $this->createStub(MDB2_Driver_Common::class);
        $a = new SwatDBTestCategory(['id' => 1]);
        $b = new SwatDBTestCategory(['id' => 2]);
        $a->parent = $b;
        $b->parent = $a;

        $a->setDatabase($db);

        $this->assertSame($db, self::getDb($b));
    }

    #[Test]
    public function saveWithoutDatabaseThrows(): void
    {
        $this->expectException(SwatDBNoDatabaseException::class);

        (new SwatDBTestProduct())->save();
    }

    #[Test]
    public function saveOfReadOnlyObjectThrowsBeforeCheckingDatabase(): void
    {
        $this->expectException(SwatDBException::class);
        $this->expectExceptionMessage('read-only');

        (new SwatDBTestProduct([], true))->save();
    }

    #[Test]
    public function deleteOfReadOnlyObjectThrows(): void
    {
        $this->expectException(SwatDBException::class);
        $this->expectExceptionMessage('read-only');

        (new SwatDBTestProduct([], true))->delete();
    }

    #[Test]
    public function flushCacheNamespacesFlushesUniqueNamespaces(): void
    {
        $cache = new SwatDBTestFlushableCache();
        $product = new SwatDBTestProduct();
        $product->setFlushableCache($cache);

        $product->flushCacheNamespaces(['a', 'b', 'a']);
        $product->flushCacheNamespaces();
        $product->flushAvailableCacheNamespaces();

        $this->assertSame(['a', 'b', 'product', 'product', 'all-products'], $cache->flushed);
    }

    #[Test]
    public function flushCacheNamespacesWithoutCacheDoesNothing(): void
    {
        $this->expectNotToPerformAssertions();

        (new SwatDBTestProduct())->flushCacheNamespaces(['a']);
    }

    // }}}

    private static function getDb(object $object): mixed
    {
        return (new ReflectionProperty($object, 'db'))->getValue($object);
    }
}
