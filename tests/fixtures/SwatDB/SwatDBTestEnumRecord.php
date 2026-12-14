<?php

/**
 * Data-object fixture mapped to the "enum_record" table.
 */
class SwatDBTestEnumRecord extends SwatDBDataObject
{
    public $id;

    /**
     * @var ?SwatDBTestStatus
     */
    public $status;

    protected function init()
    {
        $this->table = 'enum_record';
        $this->id_field = 'integer:id';
    }
}
