<?php

use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversMethod(SwatTreeFlydownNode::class, 'convertFromDataTree')]
#[CoversMethod(SwatTreeFlydownNode::class, 'addChild')]
final class SwatTreeFlydownNodeTest extends TestCase
{
    public function testConvertFromDataTreeKeepsValueAndTitle(): void
    {
        $node = SwatTreeFlydownNode::convertFromDataTree(
            new SwatDataTreeNode(5, 'Five'),
        );

        $this->assertSame(5, $node->getOption()->value);
        $this->assertSame('Five', $node->getOption()->title);
        $this->assertSame('text/plain', $node->getOption()->content_type);
    }

    public function testConvertFromDataTreeKeepsContentType(): void
    {
        $node = SwatTreeFlydownNode::convertFromDataTree(
            new SwatDataTreeNode(1, '<b>Bold</b>', 'text/xml'),
        );

        $this->assertSame('text/xml', $node->getOption()->content_type);
    }

    public function testConvertFromDataTreeConvertsDescendants(): void
    {
        $tree = new SwatDataTreeNode(1, 'Root');
        $child = new SwatDataTreeNode(2, '<i>Child</i>', 'text/xml');
        $child->addChild(new SwatDataTreeNode(3, 'Grandchild'));
        $tree->addChild($child);

        $root = SwatTreeFlydownNode::convertFromDataTree($tree);

        $children = $root->getChildren();
        $this->assertCount(1, $children);
        $this->assertInstanceOf(SwatTreeFlydownNode::class, $children[0]);
        $this->assertSame('text/xml', $children[0]->getOption()->content_type);

        $grandchildren = $children[0]->getChildren();
        $this->assertCount(1, $grandchildren);
        $this->assertSame(3, $grandchildren[0]->getOption()->value);
        $this->assertSame(
            'text/plain',
            $grandchildren[0]->getOption()->content_type,
        );
    }

    public function testAddChildConvertsDataTreeNodeKeepingContentType(): void
    {
        $parent = new SwatTreeFlydownNode(1, 'Parent');
        $parent->addChild(new SwatDataTreeNode(2, '<b>x</b>', 'text/xml'));

        $children = $parent->getChildren();
        $this->assertCount(1, $children);
        $this->assertSame('text/xml', $children[0]->getOption()->content_type);
    }
}
