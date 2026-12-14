<?php

/**
 * Indexed recordset wrapper of {@link SwatDBTestProduct} objects.
 *
 * @extends SwatDBRecordsetWrapper<SwatDBTestProduct>
 */
class SwatDBTestProductWrapper extends SwatDBRecordsetWrapper
{
    protected function init()
    {
        parent::init();
        $this->row_wrapper_class = SwatDBTestProduct::class;
        $this->index_field = 'id';
    }
}
