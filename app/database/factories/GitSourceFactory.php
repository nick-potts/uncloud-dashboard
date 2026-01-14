<?php

namespace Database\Factories;

use App\Models\GitProvider;
use App\Models\GitSource;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class GitSourceFactory extends Factory
{
    protected $model = GitSource::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'git_provider_id' => GitProvider::factory(),
            'repo' => $this->faker->userName().'/'.$this->faker->slug(2),
            'branch' => $this->faker->randomElement(['main', 'master', 'develop']),
            'context' => '.',
            'build_method' => 'dockerfile',
            'dockerfile' => 'Dockerfile',
            'wait_for_ci' => false,
        ];
    }

    public function withProvider(GitProvider $provider): static
    {
        return $this->state(fn (array $attributes) => [
            'workspace_id' => $provider->workspace_id,
            'git_provider_id' => $provider->id,
        ]);
    }
}
