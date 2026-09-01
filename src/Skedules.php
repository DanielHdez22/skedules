<?php

namespace Crimson\Skedules;

use Crimson\Skedules\Fluent\Builder;

class Skedules
{
    public function __construct(protected array $config = [])
    {
    }

    public function for(mixed $resource = null): Builder
    {
        return new Builder($resource, $this->config);
    }

    public function builder(mixed $resource = null): Builder
    {
        return new Builder($resource, $this->config);
    }
}