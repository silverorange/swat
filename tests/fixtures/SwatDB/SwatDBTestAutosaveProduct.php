<?php

/**
 * Product whose "category" internal property is saved automatically.
 */
class SwatDBTestAutosaveProduct extends SwatDBTestProduct
{
    protected function init()
    {
        parent::init();
        $this->registerInternalProperty('category', SwatDBTestCategory::class, true);
    }
}
