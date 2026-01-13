<?php

namespace App\Data\Compose;

class ServiceConfig
{
    /**
     * @param  array<string, string>  $env
     */
    public function __construct(
        public string $name,
        public string $image,
        public int $replicas = 1,
        public array $env = [],
    ) {}
}
