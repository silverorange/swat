<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * SwatDB helpers that build option arrays and trees for widgets:
 * getOptionArray(), getCascadeOptionArray(), getGroupedOptionArray(),
 * getDataTree() (fed by a query) and implodeSelection().
 *
 * @internal
 */
#[CoversClass(SwatDB::class)]
#[Group('database')]
class SwatDBOptionArrayTest extends SwatDBIntegrationTestCase
{
    // {{{ getOptionArray()

    #[Test]
    public function getOptionArrayReturnsIdToTitleMap(): void
    {
        $options = SwatDB::getOptionArray($this->db, 'tag', 'title', 'id', 'id');

        $this->assertSame([1 => 'Red', 2 => 'Yellow', 3 => 'Organic'], $options);
    }

    #[Test]
    public function getOptionArrayHonoursOrderBy(): void
    {
        $options = SwatDB::getOptionArray($this->db, 'tag', 'title', 'id', 'title desc');

        $this->assertSame([2 => 'Yellow', 1 => 'Red', 3 => 'Organic'], $options);
    }

    #[Test]
    public function getOptionArrayHonoursWhereClause(): void
    {
        $options = SwatDB::getOptionArray(
            $this->db,
            'product',
            'title',
            'id',
            'title',
            'category = 1',
        );

        $this->assertSame([1 => 'Apple', 2 => 'Banana'], $options);
    }

    #[Test]
    public function getOptionArraySupportsTextIdField(): void
    {
        $options = SwatDB::getOptionArray($this->db, 'product', 'title', 'text:sku', null, 'sku is not null');

        $this->assertSame(['APL' => 'Apple'], $options);
    }

    #[Test]
    public function getOptionArrayReturnsEmptyArrayWhenNoRows(): void
    {
        $this->assertSame([], SwatDB::getOptionArray($this->db, 'counter', 'id', 'id'));
    }

    #[Test]
    public function getOptionArrayThrowsOnError(): void
    {
        $this->expectException(SwatDBException::class);

        SwatDB::getOptionArray($this->db, 'tag', 'no_such_column', 'id');
    }

    // }}}
    // {{{ getCascadeOptionArray()

    #[Test]
    public function getCascadeOptionArrayGroupsByCascadeField(): void
    {
        $options = SwatDB::getCascadeOptionArray(
            $this->db,
            'product',
            'title',
            'id',
            'category',
            'title',
            'category is not null',
        );

        $this->assertSame(
            [
                1 => [1 => 'Apple', 2 => 'Banana'],
                2 => [3 => 'Carrot'],
                3 => [4 => 'Lemon'],
            ],
            $options,
        );
    }

    #[Test]
    public function getCascadeOptionArrayOrdersWithinGroups(): void
    {
        $options = SwatDB::getCascadeOptionArray(
            $this->db,
            'product',
            'title',
            'id',
            'category',
            'title desc',
            'category = 1',
        );

        $this->assertSame([1 => [2 => 'Banana', 1 => 'Apple']], $options);
    }

    #[Test]
    public function getCascadeOptionArrayReturnsEmptyArrayWhenNoRows(): void
    {
        $this->assertSame(
            [],
            SwatDB::getCascadeOptionArray($this->db, 'product', 'title', 'id', 'category', null, 'false'),
        );
    }

    // }}}
    // {{{ getGroupedOptionArray()

    #[Test]
    public function getGroupedOptionArrayBuildsTreeOfGroups(): void
    {
        $tree = SwatDB::getGroupedOptionArray(
            $this->db,
            'product',
            'title',
            'id',
            'category',
            'title',
            'id',
            'category',
            'category.displayorder, product.title',
        );

        $this->assertInstanceOf(SwatDataTreeNode::class, $tree);
        $this->assertNull($tree->value);
        $this->assertSame(
            [
                'Citrus'     => [4 => 'Lemon'],
                'Vegetables' => [3 => 'Carrot'],
                'Fruit'      => [1 => 'Apple', 2 => 'Banana'],
            ],
            self::flattenTree($tree),
        );
    }

    #[Test]
    public function getGroupedOptionArrayHonoursWhereClause(): void
    {
        $tree = SwatDB::getGroupedOptionArray(
            $this->db,
            'product',
            'title',
            'id',
            'category',
            'title',
            'id',
            'category',
            'product.id',
            'product.enabled',
        );

        $this->assertSame(
            [
                'Fruit'  => [1 => 'Apple', 2 => 'Banana'],
                'Citrus' => [4 => 'Lemon'],
            ],
            self::flattenTree($tree),
        );
    }

    #[Test]
    public function getGroupedOptionArrayAddsToExistingTree(): void
    {
        $root = new SwatDataTreeNode('root', 'My Root');

        $tree = SwatDB::getGroupedOptionArray(
            $this->db,
            'product',
            'title',
            'id',
            'category',
            'title',
            'id',
            'category',
            'product.id',
            'product.id = 3',
            $root,
        );

        $this->assertSame($root, $tree);
        $this->assertSame(['Vegetables' => [3 => 'Carrot']], self::flattenTree($tree));
    }

    // }}}
    // {{{ getDataTree()

    #[Test]
    public function getDataTreeBuildsTreeFromStoredProcedureResult(): void
    {
        $rs = SwatDB::executeStoredProc($this->db, 'get_category_tree', []);

        $tree = SwatDB::getDataTree($rs, 'title', 'id', 'level');

        $this->assertSame('', $tree->value);
        $this->assertCount(2, $tree->getChildren());

        [$vegetables, $fruit] = iterator_to_array($tree->getChildren(), false);
        $this->assertSame('Vegetables', $vegetables->title);
        $this->assertSame(2, $vegetables->value);
        $this->assertFalse($vegetables->hasChildren());
        $this->assertSame('Fruit', $fruit->title);
        $this->assertCount(1, $fruit->getChildren());
        $this->assertSame('Citrus', $fruit->getChildren()->current()->title);
    }

    // }}}
    // {{{ implodeSelection()

    #[Test]
    public function implodeSelectionQuotesIntegersByDefault(): void
    {
        $selection = new SwatViewSelection(['1', '2', '3']);

        $this->assertSame('1,2,3', SwatDB::implodeSelection($this->db, $selection));
    }

    #[Test]
    public function implodeSelectionQuotesUsingType(): void
    {
        $selection = new SwatViewSelection(['a', "O'Reilly"]);

        $this->assertSame(
            "'a','O''Reilly'",
            SwatDB::implodeSelection($this->db, $selection, 'text'),
        );
    }

    #[Test]
    public function implodeSelectionResultIsUsableInQuery(): void
    {
        $selection = new SwatViewSelection(['Red', 'Organic']);

        $sql = sprintf(
            'select id from tag where title in (%s) order by id',
            SwatDB::implodeSelection($this->db, $selection, 'text'),
        );

        $this->assertSame([1, 3], SwatDB::query($this->db, $sql)->getPropertyValues('id'));
    }

    #[Test]
    public function implodeSelectionOfEmptySelectionIsEmptyString(): void
    {
        $this->assertSame('', SwatDB::implodeSelection($this->db, new SwatViewSelection([])));
    }

    // }}}

    /**
     * @return array<string, array<int, string>>
     */
    private static function flattenTree(SwatDataTreeNode $tree): array
    {
        $result = [];

        foreach ($tree->getChildren() as $group) {
            $result[$group->title] = [];
            foreach ($group->getChildren() as $option) {
                $result[$group->title][$option->value] = $option->title;
            }
        }

        return $result;
    }
}
