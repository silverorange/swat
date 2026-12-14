<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SwatDB helpers that do not need a database connection.
 *
 * @internal
 */
#[CoversMethod(SwatDB::class, 'equalityOperator')]
#[CoversMethod(SwatDB::class, 'getDataTree')]
class SwatDBStaticHelpersTest extends TestCase
{
    #[Test]
    #[DataProvider('equalityOperatorProvider')]
    public function equalityOperator(mixed $value, bool $negate, string $expected): void
    {
        $this->assertSame($expected, SwatDB::equalityOperator($value, $negate));
    }

    /**
     * @return iterable<string, array{mixed, bool, string}>
     */
    public static function equalityOperatorProvider(): iterable
    {
        yield 'null' => [null, false, 'is'];

        yield 'null negated' => [null, true, 'is not'];

        yield 'value' => [1, false, '='];

        yield 'value negated' => [1, true, '!='];

        yield 'empty string' => ['', false, '='];

        yield 'zero negated' => [0, true, '!='];

        yield 'false' => [false, false, '='];
    }

    #[Test]
    public function getDataTreeBuildsNestedTree(): void
    {
        $rows = [
            (object) ['id' => 1, 'title' => 'Fruit', 'level' => 1],
            (object) ['id' => 3, 'title' => 'Citrus', 'level' => 2],
            (object) ['id' => 5, 'title' => 'Lemons', 'level' => 3],
            (object) ['id' => 6, 'title' => 'Berries', 'level' => 2],
            (object) ['id' => 2, 'title' => 'Vegetables', 'level' => 1],
        ];

        $tree = SwatDB::getDataTree($rows, 'title', 'id', 'level');

        $this->assertSame('', $tree->value);
        $this->assertSame(
            [
                'Fruit' => [
                    'Citrus'  => ['Lemons' => []],
                    'Berries' => [],
                ],
                'Vegetables' => [],
            ],
            self::treeToArray($tree),
        );
    }

    #[Test]
    public function getDataTreeKeepsIds(): void
    {
        $tree = SwatDB::getDataTree(
            [(object) ['key' => 'a', 'name' => 'A', 'depth' => 1]],
            'name',
            'key',
            'depth',
        );

        $child = $tree->getChildren()->current();
        $this->assertSame('a', $child->value);
        $this->assertSame('A', $child->title);
    }

    #[Test]
    public function getDataTreeAddsToGivenTree(): void
    {
        $root = new SwatDataTreeNode(0, 'Everything');

        $tree = SwatDB::getDataTree(
            [(object) ['id' => 1, 'title' => 'One', 'level' => 1]],
            'title',
            'id',
            'level',
            $root,
        );

        $this->assertSame($root, $tree);
        $this->assertSame(['One' => []], self::treeToArray($tree));
    }

    #[Test]
    public function getDataTreeOfEmptyResultIsEmptyRoot(): void
    {
        $tree = SwatDB::getDataTree([], 'title', 'id', 'level');

        $this->assertFalse($tree->hasChildren());
    }

    #[Test]
    public function getDataTreeAcceptsRecordset(): void
    {
        $products = new SwatDBTestUnindexedProductWrapper();
        $products->add(new SwatDBTestProduct(['id' => 1, 'title' => 'A', 'price' => 1]));
        $products->add(new SwatDBTestProduct(['id' => 2, 'title' => 'B', 'price' => 2]));

        $tree = SwatDB::getDataTree($products, 'title', 'id', 'price');

        $this->assertSame(['A' => ['B' => []]], self::treeToArray($tree));
    }

    private static function treeToArray(SwatDataTreeNode $node): array
    {
        $result = [];
        foreach ($node->getChildren() as $child) {
            $result[$child->title] = self::treeToArray($child);
        }

        return $result;
    }
}
