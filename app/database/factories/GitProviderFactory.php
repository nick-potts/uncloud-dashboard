<?php

namespace Database\Factories;

use App\Models\GitProvider;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class GitProviderFactory extends Factory
{
    protected $model = GitProvider::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'type' => $this->faker->randomElement(['github', 'gitlab', 'bitbucket']),
            'app_id' => $this->faker->uuid(),
            'credentials' => json_encode(['token' => $this->faker->sha256()]),
        ];
    }

    public function github(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'github',
        ]);
    }

    public function gitlab(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'gitlab',
        ]);
    }

    public function bitbucket(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'bitbucket',
        ]);
    }
}
