<?php

use App\Enums\DeploymentStatus;
use App\Jobs\DeployEnvironmentJob;
use App\Models\Deployment;
use App\Models\Environment;
use App\Models\Project;
use App\Models\Workspace;

test('marks deployment as failed when failed() is called', function () {
    $deployment = Deployment::factory()->create();

    $job = new DeployEnvironmentJob(deployment: $deployment);
    $job->failed(new \RuntimeException('Something went wrong'));

    expect($deployment->fresh()->status)->toBe(DeploymentStatus::Failed);
});

test('throws RuntimeException when workspace has no cluster', function () {
    $workspace = Workspace::factory()->create();
    $project = Project::factory()->for($workspace)->create();
    $environment = Environment::factory()->for($project)->for($workspace)->create();
    $deployment = Deployment::factory()->for($environment)->for($workspace)->create();

    $job = new DeployEnvironmentJob(deployment: $deployment);

    expect(fn () => $job->handle())->toThrow(RuntimeException::class, 'Workspace has no cluster');
});
