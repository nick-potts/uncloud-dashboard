<?php

namespace App\Data\Cluster;

use Spatie\LaravelData\Data;

class DeploymentState extends Data
{
    public function __construct(
        public Config $expected,
        public Config $current,
        public ?Config $in_flight = null,
    ) {}
}
