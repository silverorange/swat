<?php

/**
 * Data-object fixture mapped to the "product_note" table.
 *
 * The "product" field is an internal property so that it can be used as the
 * binding field when attaching sub-recordsets.
 *
 * @property SwatDBTestProduct $product
 */
class SwatDBTestNote extends SwatDBDataObject
{
    public $id;
    public $body;

    protected function init()
    {
        $this->table = 'product_note';
        $this->id_field = 'integer:id';
        $this->registerInternalProperty('product', SwatDBTestProduct::class);
    }
}
