<?php

/**
 * Indexed recordset wrapper of {@link SwatDBTestTag} objects.
 */
class SwatDBTestTagWrapper extends SwatDBRecordsetWrapper
{
    protected function init()
    {
        parent::init();
        $this->row_wrapper_class = SwatDBTestTag::class;
        $this->index_field = 'id';
    }
}
