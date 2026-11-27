<?php

/**
 * Recordset wrapper of {@link SwatDBTestProductTagBinding} objects.
 */
class SwatDBTestBindingWrapper extends SwatDBRecordsetWrapper
{
    protected function init()
    {
        parent::init();
        $this->row_wrapper_class = SwatDBTestProductTagBinding::class;
    }
}
