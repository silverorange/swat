<?php

/**
 * Data-object fixture mapped to the "tag" table.
 */
class SwatDBTestTag extends SwatDBDataObject
{
    public $id;
    public $title;

    protected function init()
    {
        $this->table = 'tag';
        $this->id_field = 'integer:id';
    }
}
