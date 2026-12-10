<?php

/**
 * Data-object fixture mapped to the "product" table.
 *
 * Exercises public properties, a protected property with accessors, an
 * internal property with an autoloading class, a date property, loader
 * methods and a saver method.
 *
 * @property ?SwatDBTestCategory   $category
 * @property SwatDBTestTagWrapper  $tags
 * @property SwatDBTestNoteWrapper $notes
 */
class SwatDBTestProduct extends SwatDBDataObject
{
    public $id;
    public $title;
    public $price;
    public $enabled;
    public $createdate;
    public $weight;

    protected $sku;

    /**
     * Namespaces returned by getCacheNamespaces(); settable by tests.
     */
    public static array $cache_namespaces = ['product'];

    public function getSku()
    {
        return $this->sku;
    }

    public function setSku($sku)
    {
        $this->sku = $sku === null ? null : mb_strtoupper($sku);
    }

    public function getCacheNamespaces()
    {
        return self::$cache_namespaces;
    }

    public function getAvailableCacheNamespaces()
    {
        return ['product', 'all-products'];
    }

    protected function init()
    {
        $this->table = 'product';
        $this->id_field = 'integer:id';
        $this->registerInternalProperty('category', SwatDBTestCategory::class);
        $this->registerDateProperty('createdate');
    }

    protected function getProtectedPropertyList()
    {
        return [
            'sku' => [
                'get' => 'getSku',
                'set' => 'setSku',
            ],
        ];
    }

    protected function loadTags()
    {
        $sql = sprintf(
            'select tag.* from tag
            inner join product_tag_binding on tag.id = product_tag_binding.tag
            where product_tag_binding.product = %s
            order by tag.id',
            $this->db->quote($this->id, 'integer'),
        );

        return SwatDB::query($this->db, $sql, SwatDBTestTagWrapper::class);
    }

    protected function loadNotes()
    {
        $sql = sprintf(
            'select * from product_note where product = %s order by id',
            $this->db->quote($this->id, 'integer'),
        );

        return SwatDB::query($this->db, $sql, SwatDBTestNoteWrapper::class);
    }

    protected function saveNotes()
    {
        foreach ($this->notes as $note) {
            $note->product = $this->id;
        }

        $this->notes->setDatabase($this->db);
        $this->notes->save();
    }
}
