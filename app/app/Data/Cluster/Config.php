<?php

namespace App\Data\Cluster;

use Spatie\LaravelData\Data;

class Config extends Data
{
    /**
     * @param  ServiceConfig[]  $services
     */
    public function __construct(
        public array $services,
    ) {}
}
