<?php

use App\Actions\CommitServiceAction;
use App\Data\Service\ServiceConfigSnapshot;
use App\Enums\DeploymentStatus;
use App\Models\DeploymentConfig;
use App\Models\Image;
use App\Models\Service;
use App\Models\Workspace;

it('creates deployment config with pending status by default', function () {
    $service = Service::factory()->create();
    $action = new CommitServiceAction;

    $deployment = ($action)($service);

    expect($deployment)->toBeInstanceOf(DeploymentConfig::class)
        ->and($deployment->status)->toBe(DeploymentStatus::Pending);
});

it('creates deployment config with specified status', function () {
    $service = Service::factory()->create();
    $action = new CommitServiceAction;

    $deployment = ($action)($service, DeploymentStatus::Deploying);

    expect($deployment->status)->toBe(DeploymentStatus::Deploying);
});

it('captures service config snapshot', function () {
    $workspace = Workspace::factory()->create();
    $image = Image::factory()->create([
        'workspace_id' => $workspace->id,
        'registry' => 'docker.io',
        'repository' => 'library/nginx',
        'tag' => '1.25',
    ]);

    $service = Service::factory()->create([
        'workspace_id' => $workspace->id,
        'image_source_type' => Image::class,
        'image_source_id' => $image->id,
        'replicas' => 3,
        'labels' => ['app' => 'web'],
    ]);

    $service->envVars()->create(['key' => 'APP_ENV', 'value' => 'production']);
    $service->httpEndpoints()->create([
        'container_port' => 80,
        'hostname' => 'api.example.com',
    ]);

    $action = new CommitServiceAction;
    $deployment = ($action)($service);

    expect($deployment->config)->toBeInstanceOf(ServiceConfigSnapshot::class)
        ->and($deployment->config->image)->toBe('docker.io/library/nginx:1.25')
        ->and($deployment->config->replicas)->toBe(3)
        ->and($deployment->config->labels)->toBe(['app' => 'web'])
        ->and($deployment->config->env)->toBe(['APP_ENV' => 'production'])
        ->and($deployment->config->httpEndpoints)->toHaveCount(1)
        ->and($deployment->config->httpEndpoints[0]['container_port'])->toBe(80)
        ->and($deployment->config->httpEndpoints[0]['hostname'])->toBe('api.example.com');
});

it('sets committed_at timestamp', function () {
    $service = Service::factory()->create();
    $action = new CommitServiceAction;

    $deployment = ($action)($service);

    expect($deployment->committed_at)->toBeInstanceOf(Carbon\Carbon::class)
        ->and($deployment->committed_at->diffInSeconds(now()))->toBeLessThan(5);
});

it('sets schema version to 1', function () {
    $service = Service::factory()->create();
    $action = new CommitServiceAction;

    $deployment = ($action)($service);

    expect($deployment->schema_version)->toBe(1);
});
