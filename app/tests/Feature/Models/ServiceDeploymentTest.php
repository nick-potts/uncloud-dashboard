<?php

use App\Data\Cluster\Config;
use App\Data\Cluster\ServiceConfig;
use App\Enums\DeploymentStatus;
use App\Enums\ServiceStatus;
use App\Models\Deployment;
use App\Models\Environment;
use App\Models\Image;
use App\Models\Service;
use App\Models\Workspace;

it('returns uncommitted status when no deployment exists', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
    ]);

    expect($service->getStatus())->toBe(ServiceStatus::Uncommitted);
});

it('returns deploying status when latest deployment is deploying', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deploying,
        'config' => new Config(services: [
            new ServiceConfig(name: 'web', image: 'nginx:latest'),
        ]),
    ]);

    expect($service->fresh()->getStatus())->toBe(ServiceStatus::Deploying);
});

it('returns failed status when latest deployment failed', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Failed,
        'config' => new Config(services: [
            new ServiceConfig(name: 'web', image: 'nginx:latest'),
        ]),
    ]);

    expect($service->fresh()->getStatus())->toBe(ServiceStatus::Failed);
});

it('returns offline status when service has no image in deployment', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(name: 'web', image: null),
        ]),
    ]);

    expect($service->fresh()->getStatus())->toBe(ServiceStatus::Offline);
});

it('returns online status when service has image in deployment', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(name: 'web', image: 'nginx:latest'),
        ]),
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
        'name' => 'web',
        'image_source_type' => Image::class,
        'image_source_id' => $image->id,
        'replicas' => 3,
        'labels' => ['env' => 'staging'],
    ]);

    $service->envVars()->create(['key' => 'APP_ENV', 'value' => 'staging']);

    $staged = $service->getStagedConfig();

    expect($staged)->toBeInstanceOf(ServiceConfig::class)
        ->and($staged->name)->toBe('web')
        ->and($staged->image)->toBe('docker.io/library/nginx:1.25')
        ->and($staged->replicas)->toBe(3)
        ->and($staged->labels)->toBe(['env' => 'staging'])
        ->and($staged->env)->toBe(['APP_ENV' => 'staging']);
});

it('returns committed config from latest deployment', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'api',
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(
                name: 'api',
                image: 'nginx:1.24',
                replicas: 2,
                env: ['APP_ENV' => 'production'],
                labels: ['app' => 'web'],
            ),
        ]),
    ]);

    $committed = $service->fresh()->committed_config;

    expect($committed)->toBeInstanceOf(ServiceConfig::class)
        ->and($committed->image)->toBe('nginx:1.24')
        ->and($committed->replicas)->toBe(2);
});

it('returns null committed config when no deployment exists', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
    ]);

    expect($service->committed_config)->toBeNull();
});

it('returns null committed config when service not found in deployment', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'worker',
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(name: 'web', image: 'nginx:latest'),
        ]),
    ]);

    expect($service->fresh()->committed_config)->toBeNull();
});
