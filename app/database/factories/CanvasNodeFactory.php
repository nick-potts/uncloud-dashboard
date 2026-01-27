<?php

namespace Database\Factories;

use App\Models\CanvasNode;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CanvasNodeFactory extends Factory
{
    protected $model = CanvasNode::class;

    public function definition(): array
    {
        return [
            'id' => Str::uuid()->toString(),
            'canvasable_type' => Service::class,
            'canvasable_id' => Service::factory(),
            'x' => $this->faker->numberBetween(0, 1000),
            'y' => $this->faker->numberBetween(0, 1000),
        ];
    }

    public function forService(?Service $service = null): static
    {
        return $this->state(function (array $attributes) use ($service) {
            $service ??= Service::factory()->create();

            return [
                'canvasable_type' => Service::class,
                'canvasable_id' => $service->id,
            ];
        });
    }

    public function atPosition(int $x, int $y): static
    {
        return $this->state(fn (array $attributes) => [
            'x' => $x,
            'y' => $y,
        ]);
    }
}
