<?php

/**
 * Records every namespace that is flushed.
 */
class SwatDBTestFlushableCache implements SwatDBCacheNsFlushable
{
    /**
     * @var list<string>
     */
    public array $flushed = [];

    public function flushNs($ns)
    {
        $this->flushed[] = $ns;
    }
}
