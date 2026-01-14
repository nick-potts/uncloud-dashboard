<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceEndpointHttp;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceEndpointHttpFactory extends Factory
{
    protected $model = ServiceEndpointHttp::class;

    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'container_port' => $this->faker->randomElement([80, 443, 3000, 8080, 8000]),
            'hostname' => null,
            'resolved_hostname' => null,
        ];
    }

    public function withHostname(string $hostname): static
    {
        return $this->state(fn (array $attributes) => [
            'hostname' => $hostname,
        ]);
    }

    public function resolved(string $hostname): static
    {
        return $this->state(fn (array $attributes) => [
            'resolved_hostname' => $hostname,
        ]);
    }
}
