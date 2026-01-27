<?php

use App\Actions\DiscardServiceChangesAction;
use App\Data\Cluster\Config;
use App\Data\Cluster\PortConfig;
use App\Data\Cluster\ServiceConfig;
use App\Enums\DeploymentStatus;
use App\Models\Deployment;
use App\Models\Environment;
use App\Models\Service;

it('throws exception when no committed config exists', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
    ]);
    $action = new DiscardServiceChangesAction;

    ($action)($service);
})->throws(RuntimeException::class, 'Cannot discard - service has never been deployed');

it('restores replicas from committed config', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'web',
        'replicas' => 5,
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(name: 'web', image: 'nginx:latest', replicas: 2),
        ]),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    expect($service->fresh()->replicas)->toBe(2);
});

it('restores labels from committed config', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'web',
        'labels' => ['env' => 'staging'],
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(
                name: 'web',
                image: 'nginx:latest',
                labels: ['env' => 'production', 'tier' => 'backend'],
            ),
        ]),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    expect($service->fresh()->labels)->toBe(['env' => 'production', 'tier' => 'backend']);
});

it('restores env vars from committed config', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);
    $service->envVars()->create(['key' => 'STAGED_VAR', 'value' => 'staged']);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(
                name: 'web',
                image: 'nginx:latest',
                env: ['APP_ENV' => 'production', 'DEBUG' => 'false'],
            ),
        ]),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    $envVars = $service->fresh()->envVars->pluck('value', 'key')->all();

    expect($envVars)->toBe(['APP_ENV' => 'production', 'DEBUG' => 'false']);
});

it('restores http endpoints from committed ports', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);
    $service->httpEndpoints()->create([
        'container_port' => 3000,
        'hostname' => 'staged.example.com',
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(
                name: 'web',
                image: 'nginx:latest',
                ports: [
                    new PortConfig(container_port: 80, protocol: 'https', hostname: 'api.example.com'),
                    new PortConfig(container_port: 443, protocol: 'https', hostname: 'secure.example.com'),
                ],
            ),
        ]),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    $endpoints = $service->fresh()->httpEndpoints;

    expect($endpoints)->toHaveCount(2);
    expect($endpoints->pluck('container_port')->all())->toBe([80, 443]);
});

it('removes staged env vars not in committed config', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);
    $service->envVars()->create(['key' => 'EXTRA_VAR', 'value' => 'should-be-removed']);
    $service->envVars()->create(['key' => 'ANOTHER_VAR', 'value' => 'also-removed']);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(
                name: 'web',
                image: 'nginx:latest',
                env: ['COMMITTED_VAR' => 'kept'],
            ),
        ]),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    $envVars = $service->fresh()->envVars;

    expect($envVars)->toHaveCount(1)
        ->and($envVars->first()->key)->toBe('COMMITTED_VAR');
});

it('removes staged endpoints not in committed config', function () {
    $environment = Environment::factory()->create();
    $service = Service::factory()->create([
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);
    $service->httpEndpoints()->create([
        'container_port' => 8080,
        'hostname' => 'extra.example.com',
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(name: 'web', image: 'nginx:latest'),
        ]),
    ]);

    $action = new DiscardServiceChangesAction;
    ($action)($service->fresh());

    expect($service->fresh()->httpEndpoints)->toHaveCount(0);
});
