<?php

use App\Data\Service\ServiceConfigSnapshot;
use App\Enums\DeploymentStatus;
use App\Enums\ServiceStatus;
use App\Models\DeploymentConfig;
use App\Models\Image;
use App\Models\Service;
use App\Models\Workspace;

it('has many deployment configs', function () {
    $service = Service::factory()->create();

    DeploymentConfig::factory()->count(3)->create([
        'service_id' => $service->id,
    ]);

    expect($service->deploymentConfigs)->toHaveCount(3);
});

it('has latest deployment config excluding failed', function () {
    $service = Service::factory()->create();

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'status' => DeploymentStatus::Deployed,
        'committed_at' => now()->subHour(),
    ]);

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'status' => DeploymentStatus::Failed,
        'committed_at' => now(),
    ]);

    $latest = $service->fresh()->latestDeploymentConfig;

    expect($latest)->not->toBeNull()
        ->and($latest->status)->toBe(DeploymentStatus::Deployed);
});

it('returns uncommitted status when no deployment config exists', function () {
    $service = Service::factory()->create();

    expect($service->getStatus())->toBe(ServiceStatus::Uncommitted);
});

it('returns deploying status when latest config is deploying', function () {
    $service = Service::factory()->create();

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'status' => DeploymentStatus::Deploying,
    ]);

    expect($service->fresh()->getStatus())->toBe(ServiceStatus::Deploying);
});

it('returns offline status when latest config has no image', function () {
    $service = Service::factory()->create();

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new ServiceConfigSnapshot(
            image: null,
            replicas: 1,
            env: [],
            labels: [],
            httpEndpoints: [],
        ),
    ]);

    expect($service->fresh()->getStatus())->toBe(ServiceStatus::Offline);
});

it('returns online status when latest config has image', function () {
    $service = Service::factory()->create();

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new ServiceConfigSnapshot(
            image: 'nginx:latest',
            replicas: 1,
            env: [],
            labels: [],
            httpEndpoints: [],
        ),
    ]);

    expect($service->fresh()->getStatus())->toBe(ServiceStatus::Online);
});

it('returns staged config from current service state', function () {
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
        'labels' => ['env' => 'staging'],
    ]);

    $service->envVars()->create(['key' => 'APP_ENV', 'value' => 'staging']);

    $staged = $service->getStagedConfig();

    expect($staged)->toBeInstanceOf(ServiceConfigSnapshot::class)
        ->and($staged->image)->toBe('docker.io/library/nginx:1.25')
        ->and($staged->replicas)->toBe(3)
        ->and($staged->labels)->toBe(['env' => 'staging'])
        ->and($staged->env)->toBe(['APP_ENV' => 'staging']);
});

it('returns committed config from latest deployment config', function () {
    $service = Service::factory()->create();

    $config = new ServiceConfigSnapshot(
        image: 'nginx:1.24',
        replicas: 2,
        env: ['APP_ENV' => 'production'],
        labels: ['app' => 'web'],
        httpEndpoints: [],
    );

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'config' => $config,
        'status' => DeploymentStatus::Deployed,
    ]);

    $committed = $service->fresh()->getCommittedConfig();

    expect($committed)->toBeInstanceOf(ServiceConfigSnapshot::class)
        ->and($committed->image)->toBe('nginx:1.24')
        ->and($committed->replicas)->toBe(2);
});

it('returns null committed config when no deployment exists', function () {
    $service = Service::factory()->create();

    expect($service->getCommittedConfig())->toBeNull();
});

it('returns deploying config as baseline when deployment in progress', function () {
    $service = Service::factory()->create();

    $deployingConfig = new ServiceConfigSnapshot(
        image: 'nginx:deploying',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $pendingConfig = new ServiceConfigSnapshot(
        image: 'nginx:pending',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'config' => $pendingConfig,
        'status' => DeploymentStatus::Pending,
        'committed_at' => now()->subMinute(),
    ]);

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'config' => $deployingConfig,
        'status' => DeploymentStatus::Deploying,
        'committed_at' => now(),
    ]);

    $baseline = $service->fresh()->getBaselineConfig();

    expect($baseline->image)->toBe('nginx:deploying');
});

it('returns pending config as baseline when pending exists', function () {
    $service = Service::factory()->create();

    $pendingConfig = new ServiceConfigSnapshot(
        image: 'nginx:pending',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'config' => $pendingConfig,
        'status' => DeploymentStatus::Pending,
        'committed_at' => now(),
    ]);

    $baseline = $service->fresh()->getBaselineConfig();

    expect($baseline->image)->toBe('nginx:pending');
});
