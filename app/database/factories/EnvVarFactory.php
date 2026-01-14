<?php

namespace Database\Factories;

use App\Models\EnvVar;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

class EnvVarFactory extends Factory
{
    protected $model = EnvVar::class;

    public function definition(): array
    {
        return [
            'env_varable_type' => Service::class,
            'env_varable_id' => Service::factory(),
            'key' => strtoupper($this->faker->word()),
            'value' => $this->faker->word(),
            'sealed' => false,
        ];
    }

    public function sealed(): static
    {
        return $this->state(fn (array $attributes) => [
            'sealed' => true,
        ]);
    }

    public function forService(Service $service): static
    {
        return $this->state(fn (array $attributes) => [
            'env_varable_type' => Service::class,
            'env_varable_id' => $service->id,
        ]);
    }
}
