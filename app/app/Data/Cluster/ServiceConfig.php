<?php

namespace App\Data\Cluster;

use App\Models\Service;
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
        public ?string $image = null,
        public int $replicas = 1,
        public array $env = [],
        public array $labels = [],
        public array $ports = [],
        public array $volumes = [],
    ) {}

    public static function fromService(Service $service): self
    {
        $service->loadMissing(['envVars', 'httpEndpoints', 'imageSource']);

        return new self(
            name: $service->name,
            image: $service->getDeployableImage(),
            replicas: $service->replicas,
            env: $service->envVars->pluck('value', 'key')->all(),
            labels: $service->labels ?? [],
            ports: $service->httpEndpoints->map(fn ($e) => new PortConfig(
                container_port: $e->container_port,
                protocol: 'https',
                hostname: $e->hostname,
            ))->all(),
        );
    }
}
