<?php

use App\Data\Service\ServiceConfigSnapshot;
use App\Models\Image;
use App\Models\Service;
use App\Models\Workspace;

it('creates snapshot from service', function () {
    $service = Service::factory()->create(['replicas' => 2]);

    $snapshot = ServiceConfigSnapshot::fromService($service);

    expect($snapshot)->toBeInstanceOf(ServiceConfigSnapshot::class)
        ->and($snapshot->replicas)->toBe(2);
});

it('captures image from image source', function () {
    $workspace = Workspace::factory()->create();
    $image = Image::factory()->create([
        'workspace_id' => $workspace->id,
        'registry' => 'ghcr.io',
        'repository' => 'org/app',
        'tag' => 'v2.0.0',
    ]);

    $service = Service::factory()->create([
        'workspace_id' => $workspace->id,
        'image_source_type' => Image::class,
        'image_source_id' => $image->id,
    ]);

    $snapshot = ServiceConfigSnapshot::fromService($service);

    expect($snapshot->image)->toBe('ghcr.io/org/app:v2.0.0');
});

it('captures replicas', function () {
    $service = Service::factory()->create(['replicas' => 5]);

    $snapshot = ServiceConfigSnapshot::fromService($service);

    expect($snapshot->replicas)->toBe(5);
});

it('captures env vars as key-value array', function () {
    $service = Service::factory()->create();
    $service->envVars()->create(['key' => 'APP_ENV', 'value' => 'production']);
    $service->envVars()->create(['key' => 'DEBUG', 'value' => 'false']);

    $snapshot = ServiceConfigSnapshot::fromService($service);

    expect($snapshot->env)->toBe([
        'APP_ENV' => 'production',
        'DEBUG' => 'false',
    ]);
});

it('captures labels', function () {
    $service = Service::factory()->create([
        'labels' => ['app' => 'web', 'tier' => 'frontend'],
    ]);

    $snapshot = ServiceConfigSnapshot::fromService($service);

    expect($snapshot->labels)->toBe(['app' => 'web', 'tier' => 'frontend']);
});

it('captures http endpoints', function () {
    $service = Service::factory()->create();
    $service->httpEndpoints()->create([
        'container_port' => 80,
        'hostname' => 'api.example.com',
    ]);
    $service->httpEndpoints()->create([
        'container_port' => 443,
        'hostname' => 'secure.example.com',
    ]);

    $snapshot = ServiceConfigSnapshot::fromService($service);

    expect($snapshot->httpEndpoints)->toHaveCount(2)
        ->and($snapshot->httpEndpoints[0])->toBe([
            'container_port' => 80,
            'hostname' => 'api.example.com',
        ])
        ->and($snapshot->httpEndpoints[1])->toBe([
            'container_port' => 443,
            'hostname' => 'secure.example.com',
        ]);
});

it('handles null image source', function () {
    $service = Service::factory()->create([
        'image_source_type' => null,
        'image_source_id' => null,
    ]);

    $snapshot = ServiceConfigSnapshot::fromService($service);

    expect($snapshot->image)->toBeNull();
});

it('handles empty env vars', function () {
    $service = Service::factory()->create();

    $snapshot = ServiceConfigSnapshot::fromService($service);

    expect($snapshot->env)->toBe([]);
});

it('handles empty labels', function () {
    $service = Service::factory()->create(['labels' => null]);

    $snapshot = ServiceConfigSnapshot::fromService($service);

    expect($snapshot->labels)->toBe([]);
});
