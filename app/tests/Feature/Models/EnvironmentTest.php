<?php

use App\Models\Deployment;
use App\Models\Environment;
use App\Models\Project;
use App\Models\Service;
use App\Models\Workspace;

it('belongs to project', function () {
    $project = Project::factory()->create();
    $environment = Environment::factory()->create(['project_id' => $project->id]);

    expect($environment->project)->toBeInstanceOf(Project::class)
        ->and($environment->project->id)->toBe($project->id);
});

it('has many services', function () {
    $environment = Environment::factory()->create();

    Service::factory()->count(2)->create([
        'workspace_id' => $environment->workspace_id,
        'environment_id' => $environment->id,
    ]);

    expect($environment->services)->toHaveCount(2);
});

it('has many deployments', function () {
    $environment = Environment::factory()->create();

    Deployment::factory()->count(3)->create([
        'environment_id' => $environment->id,
    ]);

    expect($environment->deployments)->toHaveCount(3);
});

it('returns latest deployment', function () {
    $environment = Environment::factory()->create();

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'created_at' => now()->subHour(),
    ]);

    $latest = Deployment::factory()->create([
        'environment_id' => $environment->id,
        'created_at' => now(),
    ]);

    expect($environment->fresh()->latestDeployment->id)->toBe($latest->id);
});

it('belongs to workspace', function () {
    $workspace = Workspace::factory()->create();
    $environment = Environment::factory()->create(['workspace_id' => $workspace->id]);

    expect($environment->workspace)->toBeInstanceOf(Workspace::class)
        ->and($environment->workspace->id)->toBe($workspace->id);
});
