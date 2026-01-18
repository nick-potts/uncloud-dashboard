<?php

use App\Actions\DiscardServiceChangesAction;
use App\Data\Service\ServiceConfigSnapshot;
use App\Enums\DeploymentStatus;
use App\Models\DeploymentConfig;
use App\Models\Service;

it('throws exception when no committed config exists', function () {
    $service = Service::factory()->create();
    $action = new DiscardServiceChangesAction;

    ($action)($service);
})->throws(RuntimeException::class, 'Cannot discard - service has never been deployed');

it('restores replicas from committed config', function () {
    $service = Service::factory()->create(['replicas' => 5]);

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new ServiceConfigSnapshot(
            image: 'nginx:latest',
            replicas: 2,
            env: [],
            labels: [],
            httpEndpoints: [],
        ),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    expect($service->fresh()->replicas)->toBe(2);
});

it('restores labels from committed config', function () {
    $service = Service::factory()->create(['labels' => ['env' => 'staging']]);

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new ServiceConfigSnapshot(
            image: 'nginx:latest',
            replicas: 1,
            env: [],
            labels: ['env' => 'production', 'tier' => 'backend'],
            httpEndpoints: [],
        ),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    expect($service->fresh()->labels)->toBe(['env' => 'production', 'tier' => 'backend']);
});

it('restores env vars from committed config', function () {
    $service = Service::factory()->create();
    $service->envVars()->create(['key' => 'STAGED_VAR', 'value' => 'staged']);

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new ServiceConfigSnapshot(
            image: 'nginx:latest',
            replicas: 1,
            env: ['APP_ENV' => 'production', 'DEBUG' => 'false'],
            labels: [],
            httpEndpoints: [],
        ),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    $envVars = $service->fresh()->envVars->pluck('value', 'key')->all();

    expect($envVars)->toBe(['APP_ENV' => 'production', 'DEBUG' => 'false']);
});

it('restores http endpoints from committed config', function () {
    $service = Service::factory()->create();
    $service->httpEndpoints()->create([
        'container_port' => 3000,
        'hostname' => 'staged.example.com',
    ]);

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new ServiceConfigSnapshot(
            image: 'nginx:latest',
            replicas: 1,
            env: [],
            labels: [],
            httpEndpoints: [
                ['container_port' => 80, 'hostname' => 'api.example.com'],
                ['container_port' => 443, 'hostname' => 'secure.example.com'],
            ],
        ),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    $endpoints = $service->fresh()->httpEndpoints;

    expect($endpoints)->toHaveCount(2);
    expect($endpoints->pluck('container_port')->all())->toBe([80, 443]);
});

it('removes staged env vars not in committed config', function () {
    $service = Service::factory()->create();
    $service->envVars()->create(['key' => 'EXTRA_VAR', 'value' => 'should-be-removed']);
    $service->envVars()->create(['key' => 'ANOTHER_VAR', 'value' => 'also-removed']);

    DeploymentConfig::factory()->create([
        'service_id' => $service->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new ServiceConfigSnapshot(
            image: 'nginx:latest',
            replicas: 1,
            env: ['COMMITTED_VAR' => 'kept'],
            labels: [],
            httpEndpoints: [],
        ),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    $envVars = $service->fresh()->envVars;

    expect($envVars)->toHaveCount(1)
        ->and($envVars->first()->key)->toBe('COMMITTED_VAR');
});

it('removes staged endpoints not in committed config', function () {
    $service = Service::factory()->create();
    $service->httpEndpoints()->create([
        'container_port' => 8080,
        'hostname' => 'extra.example.com',
    ]);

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

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    expect($service->fresh()->httpEndpoints)->toHaveCount(0);
});
