<?php

use App\Data\Service\ServiceConfigSnapshot;
use App\Enums\DeploymentStatus;
use App\Models\DeploymentConfig;
use App\Models\Service;

it('belongs to service', function () {
    $service = Service::factory()->create();
    $deployment = DeploymentConfig::factory()->create([
        'service_id' => $service->id,
    ]);

    expect($deployment->service)->toBeInstanceOf(Service::class)
        ->and($deployment->service->id)->toBe($service->id);
});

it('casts config to ServiceConfigSnapshot', function () {
    $deployment = DeploymentConfig::factory()->create([
        'config' => new ServiceConfigSnapshot(
            image: 'nginx:latest',
            replicas: 2,
            env: ['APP_ENV' => 'production'],
            labels: ['app' => 'web'],
            httpEndpoints: [],
        ),
    ]);

    expect($deployment->config)->toBeInstanceOf(ServiceConfigSnapshot::class)
        ->and($deployment->config->image)->toBe('nginx:latest')
        ->and($deployment->config->replicas)->toBe(2)
        ->and($deployment->config->env)->toBe(['APP_ENV' => 'production'])
        ->and($deployment->config->labels)->toBe(['app' => 'web']);
});

it('casts status to DeploymentStatus enum', function () {
    $deployment = DeploymentConfig::factory()->create([
        'status' => DeploymentStatus::Deploying,
    ]);

    expect($deployment->status)->toBe(DeploymentStatus::Deploying);
});

it('casts committed_at to datetime', function () {
    $now = now();
    $deployment = DeploymentConfig::factory()->create([
        'committed_at' => $now,
    ]);

    expect($deployment->committed_at)->toBeInstanceOf(Carbon\Carbon::class)
        ->and($deployment->committed_at->timestamp)->toBe($now->timestamp);
});
