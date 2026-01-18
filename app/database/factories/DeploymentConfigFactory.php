<?php

namespace Database\Factories;

use App\Data\Service\ServiceConfigSnapshot;
use App\Enums\DeploymentStatus;
use App\Models\DeploymentConfig;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeploymentConfig>
 */
class DeploymentConfigFactory extends Factory
{
    protected $model = DeploymentConfig::class;

    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'workspace_id' => fn (array $attributes) => Service::find($attributes['service_id'])->workspace_id,
            'config' => new ServiceConfigSnapshot(
                image: 'nginx:latest',
                replicas: 1,
                env: [],
                labels: [],
                httpEndpoints: [],
            ),
            'schema_version' => 1,
            'status' => DeploymentStatus::Pending,
            'committed_at' => now(),
        ];
    }
}
