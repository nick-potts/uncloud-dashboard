<?php

namespace App\Data\Compose;

class DeploymentConfig
{
    /**
     * @param  ServiceConfig[]  $services
     */
    public function __construct(
        public array $services,
    ) {}
}
