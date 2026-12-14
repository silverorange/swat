<?php

/**
 * Data-object fixture mapped to the "category" table.
 *
 * @property ?SwatDBTestCategory      $parent
 * @property SwatDBTestProductWrapper $products
 */
class SwatDBTestCategory extends SwatDBDataObject
{
    public $id;
    public $title;
    public $displayorder;

    protected function init()
    {
        $this->table = 'category';
        $this->id_field = 'integer:id';
        $this->registerInternalProperty('parent', self::class);
    }

    protected function loadProducts()
    {
        $sql = sprintf(
            'select * from product where category = %s order by id',
            $this->db->quote($this->id, 'integer'),
        );

        return SwatDB::query($this->db, $sql, SwatDBTestProductWrapper::class);
    }
}
