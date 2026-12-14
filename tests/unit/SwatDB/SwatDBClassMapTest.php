<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SwatDBClassMap::class)]
class SwatDBClassMapTest extends TestCase
{
    private array $original_map;

    protected function setUp(): void
    {
        $this->original_map = $this->getMapProperty()->getValue();
    }

    protected function tearDown(): void
    {
        $this->getMapProperty()->setValue(null, $this->original_map);
    }

    #[Test]
    public function getReturnsSameClassWhenNotMapped(): void
    {
        $this->assertSame(SwatDBTestProduct::class, SwatDBClassMap::get(SwatDBTestProduct::class));
    }

    #[Test]
    public function getReturnsMappedClass(): void
    {
        SwatDBClassMap::add(SwatDBTestProduct::class, SwatDBTestSpecialProduct::class);

        $this->assertSame(SwatDBTestSpecialProduct::class, SwatDBClassMap::get(SwatDBTestProduct::class));
    }

    #[Test]
    public function getFollowsChainedMappings(): void
    {
        SwatDBClassMap::add(SwatDBTestProduct::class, SwatDBTestSpecialProduct::class);
        SwatDBClassMap::add(SwatDBTestSpecialProduct::class, SwatDBTestExtraSpecialProduct::class);

        $this->assertSame(SwatDBTestExtraSpecialProduct::class, SwatDBClassMap::get(SwatDBTestProduct::class));
        $this->assertSame(SwatDBTestExtraSpecialProduct::class, SwatDBClassMap::get(SwatDBTestSpecialProduct::class));
    }

    #[Test]
    public function addOverwritesExistingMapping(): void
    {
        SwatDBClassMap::add(SwatDBTestProduct::class, SwatDBTestExtraSpecialProduct::class);
        SwatDBClassMap::add(SwatDBTestProduct::class, SwatDBTestSpecialProduct::class);

        $this->assertSame(SwatDBTestSpecialProduct::class, SwatDBClassMap::get(SwatDBTestProduct::class));
    }

    #[Test]
    public function addRejectsNonSubclass(): void
    {
        $this->expectException(SwatInvalidClassException::class);

        SwatDBClassMap::add(SwatDBTestProduct::class, SwatDBTestTag::class);
    }

    #[Test]
    public function addRejectsMappingToSameClass(): void
    {
        $this->expectException(SwatInvalidClassException::class);

        SwatDBClassMap::add(SwatDBTestProduct::class, SwatDBTestProduct::class);
    }

    #[Test]
    public function addRejectsMappingToParentClass(): void
    {
        $this->expectException(SwatInvalidClassException::class);

        SwatDBClassMap::add(SwatDBTestSpecialProduct::class, SwatDBTestProduct::class);
    }

    #[Test]
    public function newInstantiatesMappedClass(): void
    {
        SwatDBClassMap::add(SwatDBTestProduct::class, SwatDBTestSpecialProduct::class);

        $this->assertInstanceOf(SwatDBTestSpecialProduct::class, SwatDBClassMap::new(SwatDBTestProduct::class));
    }

    #[Test]
    public function newPassesConstructorArguments(): void
    {
        $product = SwatDBClassMap::new(SwatDBTestProduct::class, ['id' => 3, 'title' => 'Carrot'], true);

        $this->assertInstanceOf(SwatDBTestProduct::class, $product);
        $this->assertSame('Carrot', $product->title);
        $this->assertFalse($product->isModified(), 'read-only flag should be passed');
    }

    private function getMapProperty(): ReflectionProperty
    {
        return new ReflectionProperty(SwatDBClassMap::class, 'map');
    }
}
