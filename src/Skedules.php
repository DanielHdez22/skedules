<?php

namespace Crimson\Skedules;

use Crimson\Skedules\Fluent\Builder;

class Skedules
{
    public function for(mixed $resource = null): Builder
    {
        return new Builder($resource);
    }

    public function builder(mixed $resource = null): Builder
    {
        return new Builder($resource);
    }
}