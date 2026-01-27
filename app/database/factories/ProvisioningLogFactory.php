<?php

namespace Database\Factories;

use App\Models\Provisioning;
use App\Models\ProvisioningLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class ProvisioningLogFactory extends Factory
{
    protected $model = ProvisioningLog::class;

    public function definition(): array
    {
        return [
            'provisioning_id' => Provisioning::factory(),
            'category' => $this->faker->randomElement(['info', 'warning', 'error', 'debug']),
            'message' => $this->faker->sentence(),
            'is_output' => false,
            'created_at' => Carbon::now(),
        ];
    }

    public function output(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_output' => true,
        ]);
    }

    public function error(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'error',
        ]);
    }
}
