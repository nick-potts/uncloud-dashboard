<?php

use App\Models\Environment;
use App\Models\Project;
use App\Models\Service;
use App\Models\Workspace;

it('belongs to workspace', function () {
    $workspace = Workspace::factory()->create();
    $project = Project::factory()->create(['workspace_id' => $workspace->id]);

    expect($project->workspace)->toBeInstanceOf(Workspace::class)
        ->and($project->workspace->id)->toBe($workspace->id);
});

it('has many services', function () {
    $project = Project::factory()->create();

    Service::factory()->count(2)->create([
        'workspace_id' => $project->workspace_id,
        'project_id' => $project->id,
    ]);

    expect($project->services)->toHaveCount(2);
});

it('has many environments', function () {
    $project = Project::factory()->create();

    Environment::factory()->count(2)->create([
        'workspace_id' => $project->workspace_id,
        'project_id' => $project->id,
    ]);

    expect($project->environments)->toHaveCount(2);
});

it('returns default environment when set', function () {
    $workspace = Workspace::factory()->create();
    $project = Project::factory()->create(['workspace_id' => $workspace->id]);

    $environment = Environment::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'name' => 'Staging',
    ]);

    $project->update(['default_environment_id' => $environment->id]);

    expect($project->fresh()->defaultEnvironment)->toBeInstanceOf(Environment::class)
        ->and($project->fresh()->defaultEnvironment->id)->toBe($environment->id)
        ->and($project->fresh()->defaultEnvironment->name)->toBe('Staging');
});

it('returns fallback default environment with Production name when not set', function () {
    $workspace = Workspace::factory()->create();
    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'default_environment_id' => null,
    ]);

    $defaultEnv = $project->defaultEnvironment;

    expect($defaultEnv)->toBeInstanceOf(Environment::class)
        ->and($defaultEnv->name)->toBe('Production')
        ->and($defaultEnv->workspace_id)->toBe($workspace->id)
        ->and($defaultEnv->project_id)->toBe($project->id)
        ->and($defaultEnv->exists)->toBeFalse();
});
