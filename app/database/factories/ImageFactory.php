<?php

namespace Database\Factories;

use App\Models\Image;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class ImageFactory extends Factory
{
    protected $model = Image::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'registry' => null,
            'repository' => $this->faker->randomElement(['nginx', 'redis', 'postgres', 'mysql']),
            'tag' => $this->faker->randomElement(['latest', '1.0', '2.0', 'alpine']),
        ];
    }

    public function withRegistry(string $registry = 'ghcr.io'): static
    {
        return $this->state(fn (array $attributes) => [
            'registry' => $registry,
            'repository' => $this->faker->userName().'/'.$this->faker->slug(1),
        ]);
    }

    public function dockerHub(): static
    {
        return $this->state(fn (array $attributes) => [
            'registry' => null,
        ]);
    }
}
