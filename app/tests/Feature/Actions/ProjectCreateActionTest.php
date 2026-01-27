<?php

use App\Actions\ProjectCreateAction;
use App\Models\Workspace;
use Webmozart\Assert\InvalidArgumentException;

it('creates project with given name', function () {
    $workspace = Workspace::factory()->create();
    $id = fake()->uuid();
    $envId = fake()->uuid();

    $project = app(ProjectCreateAction::class)($workspace, $id, 'my-project', $envId);

    expect($project->name)->toBe('my-project')
        ->and($project->id)->toBe($id)
        ->and($project->workspace_id)->toBe($workspace->id);
});

it('creates default Production environment', function () {
    $workspace = Workspace::factory()->create();
    $envId = fake()->uuid();

    $project = app(ProjectCreateAction::class)($workspace, fake()->uuid(), 'test-project', $envId);

    $environment = $project->environments()->first();

    expect($environment)->not->toBeNull()
        ->and($environment->id)->toBe($envId)
        ->and($environment->name)->toBe('Production');
});

it('sets default_environment_id on project', function () {
    $workspace = Workspace::factory()->create();
    $envId = fake()->uuid();

    $project = app(ProjectCreateAction::class)($workspace, fake()->uuid(), 'test-project', $envId);

    expect($project->fresh()->default_environment_id)->toBe($envId);
});

it('auto-generates name when name is null', function () {
    $workspace = Workspace::factory()->create();

    $project = app(ProjectCreateAction::class)($workspace, fake()->uuid(), null, fake()->uuid());

    expect($project->name)->toBeString()->not->toBeEmpty();
});

it('throws InvalidArgumentException for invalid UUID id', function () {
    $workspace = Workspace::factory()->create();

    app(ProjectCreateAction::class)($workspace, 'not-a-uuid', 'test', fake()->uuid());
})->throws(InvalidArgumentException::class);
