<?php

use App\Actions\DeployEnvironmentAction;
use App\Enums\DeploymentStatus;
use App\Jobs\DeployEnvironmentJob;
use App\Models\Environment;
use App\Models\Service;
use Illuminate\Support\Facades\Queue;

it('creates deployment snapshot from environment services', function () {
    Queue::fake();
    $environment = Environment::factory()->create();
    Service::factory()->withImage()->create([
        'environment_id' => $environment->id,
        'workspace_id' => $environment->workspace_id,
        'project_id' => $environment->project_id,
    ]);

    $deployment = app(DeployEnvironmentAction::class)($environment);

    expect($deployment)->not->toBeNull()
        ->and($deployment->environment_id)->toBe($environment->id)
        ->and($deployment->config->services)->toHaveCount(1);
});

it('filters out services without images', function () {
    Queue::fake();
    $environment = Environment::factory()->create();

    Service::factory()->withImage()->create([
        'environment_id' => $environment->id,
        'workspace_id' => $environment->workspace_id,
        'project_id' => $environment->project_id,
    ]);

    Service::factory()->create([
        'environment_id' => $environment->id,
        'workspace_id' => $environment->workspace_id,
        'project_id' => $environment->project_id,
    ]);

    $deployment = app(DeployEnvironmentAction::class)($environment);

    expect($deployment->config->services)->toHaveCount(1);
});

it('dispatches DeployEnvironmentJob when deploy is true', function () {
    Queue::fake();
    $environment = Environment::factory()->create();
    Service::factory()->withImage()->create([
        'environment_id' => $environment->id,
        'workspace_id' => $environment->workspace_id,
        'project_id' => $environment->project_id,
    ]);

    app(DeployEnvironmentAction::class)($environment, deploy: true);

    Queue::assertPushed(DeployEnvironmentJob::class);
});

it('returns null when no valid services exist', function () {
    Queue::fake();
    $environment = Environment::factory()->create();
    Service::factory()->create([
        'environment_id' => $environment->id,
        'workspace_id' => $environment->workspace_id,
        'project_id' => $environment->project_id,
    ]);

    $result = app(DeployEnvironmentAction::class)($environment);

    expect($result)->toBeNull();
    Queue::assertNotPushed(DeployEnvironmentJob::class);
});

it('commit-only mode does not dispatch job and sets status to committed', function () {
    Queue::fake();
    $environment = Environment::factory()->create();
    Service::factory()->withImage()->create([
        'environment_id' => $environment->id,
        'workspace_id' => $environment->workspace_id,
        'project_id' => $environment->project_id,
    ]);

    $deployment = app(DeployEnvironmentAction::class)($environment, deploy: false);

    expect($deployment->status)->toBe(DeploymentStatus::Committed);
    Queue::assertNotPushed(DeployEnvironmentJob::class);
});
