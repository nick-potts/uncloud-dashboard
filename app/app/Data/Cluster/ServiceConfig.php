<?php

namespace App\Data\Cluster;

use Spatie\LaravelData\Data;

class ServiceConfig extends Data
{
    /**
     * @param  array<string, string>  $env
     * @param  array<string, string>  $labels
     * @param  PortConfig[]  $ports
     * @param  VolumeConfig[]  $volumes
     */
    public function __construct(
        public string $name,
        public string $image,
        public int $replicas = 1,
        public array $env = [],
        public array $labels = [],
        public array $ports = [],
        public array $volumes = [],
    ) {}
}
