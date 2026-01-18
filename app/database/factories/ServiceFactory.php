<?php

namespace Database\Factories;

use App\Models\Environment;
use App\Models\GitSource;
use App\Models\Image;
use App\Models\Project;
use App\Models\Service;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'project_id' => Project::factory(),
            'environment_id' => Environment::factory(),
            'name' => $this->faker->word(),
            'image_source_type' => null,
            'image_source_id' => null,
            'replicas' => 1,
            'labels' => null,
        ];
    }

    public function withImage(?Image $image = null): static
    {
        return $this->state(function (array $attributes) use ($image) {
            $image ??= Image::factory()->create([
                'workspace_id' => $attributes['workspace_id'],
            ]);

            return [
                'image_source_type' => Image::class,
                'image_source_id' => $image->id,
            ];
        });
    }

    public function withGitSource(?GitSource $gitSource = null): static
    {
        return $this->state(function (array $attributes) use ($gitSource) {
            $gitSource ??= GitSource::factory()->create([
                'workspace_id' => $attributes['workspace_id'],
            ]);

            return [
                'image_source_type' => GitSource::class,
                'image_source_id' => $gitSource->id,
            ];
        });
    }

    public function withReplicas(int $replicas): static
    {
        return $this->state(fn (array $attributes) => [
            'replicas' => $replicas,
        ]);
    }

    public function withLabels(array $labels): static
    {
        return $this->state(fn (array $attributes) => [
            'labels' => $labels,
        ]);
    }
}
