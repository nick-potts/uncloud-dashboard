<?php

namespace App\Data\Service;

use App\Data\Pipes\MigrateSchemaVersionPipe;
use App\Models\Service;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataPipeline;

class ServiceConfigSnapshot extends Data
{
    public int $schema_version = MigrateSchemaVersionPipe::CURRENT_VERSION;

    public static function pipeline(): DataPipeline
    {
        return parent::pipeline()->firstThrough(MigrateSchemaVersionPipe::class);
    }

    /**
     * @param  array<string, string>  $env
     * @param  array<string, string>  $labels
     * @param  array<array{container_port: int, hostname: string}>  $httpEndpoints
     */
    public function __construct(
        public ?string $image,
        public int $replicas,
        public array $env,
        public array $labels,
        public array $httpEndpoints,
    ) {}

    public static function fromService(Service $service): self
    {
        $service->loadMissing(['envVars', 'httpEndpoints', 'imageSource']);

        return new self(
            image: $service->getDeployableImage(),
            replicas: $service->replicas,
            env: $service->envVars->pluck('value', 'key')->all(),
            labels: $service->labels ?? [],
            httpEndpoints: $service->httpEndpoints->map(fn ($e) => [
                'container_port' => $e->container_port,
                'hostname' => $e->hostname,
            ])->all(),
        );
    }
}
