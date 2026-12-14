<?php

/**
 * Recordset wrapper of {@link SwatDBTestProduct} objects with no index field.
 *
 * @extends SwatDBRecordsetWrapper<SwatDBTestProduct>
 */
class SwatDBTestUnindexedProductWrapper extends SwatDBRecordsetWrapper
{
    protected function init()
    {
        parent::init();
        $this->row_wrapper_class = SwatDBTestProduct::class;
    }
}
