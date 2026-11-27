<?php

/**
 * Indexed recordset wrapper of {@link SwatDBTestCategory} objects.
 */
class SwatDBTestCategoryWrapper extends SwatDBRecordsetWrapper
{
    protected function init()
    {
        parent::init();
        $this->row_wrapper_class = SwatDBTestCategory::class;
        $this->index_field = 'id';
    }
}
