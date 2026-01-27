<?php

namespace Database\Factories;

use App\Data\Cluster\Config;
use App\Data\Cluster\ServiceConfig;
use App\Enums\DeploymentStatus;
use App\Models\Deployment;
use App\Models\Environment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deployment>
 */
class DeploymentFactory extends Factory
{
    protected $model = Deployment::class;

    public function definition(): array
    {
        return [
            'environment_id' => Environment::factory(),
            'workspace_id' => fn (array $attributes) => Environment::find($attributes['environment_id'])->workspace_id,
            'config' => new Config(services: [
                new ServiceConfig(
                    name: 'web',
                    image: 'nginx:latest',
                ),
            ]),
            'status' => DeploymentStatus::Committed,
        ];
    }

    public function deploying(): static
    {
        return $this->state(fn () => ['status' => DeploymentStatus::Deploying]);
    }

    public function deployed(): static
    {
        return $this->state(fn () => ['status' => DeploymentStatus::Deployed]);
    }

    public function failed(): static
    {
        return $this->state(fn () => ['status' => DeploymentStatus::Failed]);
    }
}
