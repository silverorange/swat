<?php

/**
 * Indexed recordset wrapper of {@link SwatDBTestProduct} objects.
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
