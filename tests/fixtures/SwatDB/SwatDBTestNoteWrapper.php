<?php

/**
 * Indexed recordset wrapper of {@link SwatDBTestNote} objects.
 *
 * @extends SwatDBRecordsetWrapper<SwatDBTestNote>
 */
class SwatDBTestNoteWrapper extends SwatDBRecordsetWrapper
{
    protected function init()
    {
        parent::init();
        $this->row_wrapper_class = SwatDBTestNote::class;
        $this->index_field = 'id';
    }
}
