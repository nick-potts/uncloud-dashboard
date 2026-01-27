<?php

namespace Database\Factories;

use App\Enums\ProvisioningStatus;
use App\Models\Provisioning;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class ProvisioningFactory extends Factory
{
    protected $model = Provisioning::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'status' => ProvisioningStatus::Pending,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }

    public function running(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProvisioningStatus::Running,
            'started_at' => Carbon::now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProvisioningStatus::Completed,
            'started_at' => Carbon::now()->subMinutes(5),
            'completed_at' => Carbon::now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProvisioningStatus::Failed,
            'started_at' => Carbon::now()->subMinutes(5),
            'completed_at' => Carbon::now(),
            'error_message' => $this->faker->sentence(),
        ]);
    }
}
