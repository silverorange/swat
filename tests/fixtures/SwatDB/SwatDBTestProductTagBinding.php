<?php

/**
 * Binding-table data-object fixture with no id field.
 */
class SwatDBTestProductTagBinding extends SwatDBDataObject
{
    public $product;
    public $tag;

    protected function init()
    {
        $this->table = 'product_tag_binding';
    }
}
