<?php

namespace Hboie\DataIOBundle\Tests;

use Hboie\DataIOBundle\Validation\DatabaseLookup;

/**
 * DatabaseLookup variant for tests: instead of building and executing a
 * Doctrine query, it returns a preset result. This avoids mocking the
 * Doctrine query stack (QueryBuilder/Query), which is not reliably possible
 * across ORM versions (Query is final in ORM 3).
 */
class TestableDatabaseLookup extends DatabaseLookup
{
    /**
     * @var object|null
     */
    private $lookupResult = null;

    public function setLookupResult(?object $lookupResult): void
    {
        $this->lookupResult = $lookupResult;
    }

    protected function findLookupEntity($lookupField, $lookupValue, $targetField)
    {
        return $this->lookupResult;
    }
}
