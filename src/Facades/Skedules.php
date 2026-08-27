<?php

namespace Crimson\Skedules\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Crimson\Skedules\Fluent\Builder for(mixed $resource = null)
 * @method static \Crimson\Skedules\Fluent\Builder builder(mixed $resource = null)
 *
 * @see \Crimson\Skedules\Skedules
 */
class Skedules extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'skedules';
    }
}