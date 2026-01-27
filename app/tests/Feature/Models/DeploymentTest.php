<?php

use App\Data\Cluster\Config;
use App\Data\Cluster\ServiceConfig;
use App\Enums\DeploymentStatus;
use App\Models\Deployment;
use App\Models\Environment;

it('belongs to environment', function () {
    $environment = Environment::factory()->create();
    $deployment = Deployment::factory()->create([
        'environment_id' => $environment->id,
    ]);

    expect($deployment->environment)->toBeInstanceOf(Environment::class)
        ->and($deployment->environment->id)->toBe($environment->id);
});

it('casts config to Config', function () {
    $deployment = Deployment::factory()->create([
        'config' => new Config(services: [
            new ServiceConfig(
                name: 'web',
                image: 'nginx:latest',
                replicas: 2,
                env: ['APP_ENV' => 'production'],
                labels: ['app' => 'web'],
            ),
        ]),
    ]);

    $deployment->refresh();

    expect($deployment->config)->toBeInstanceOf(Config::class)
        ->and($deployment->config->services)->toHaveCount(1)
        ->and($deployment->config->services[0]->name)->toBe('web')
        ->and($deployment->config->services[0]->image)->toBe('nginx:latest')
        ->and($deployment->config->services[0]->replicas)->toBe(2);
});

it('casts status to DeploymentStatus enum', function () {
    $deployment = Deployment::factory()->create([
        'status' => DeploymentStatus::Deploying,
    ]);

    expect($deployment->status)->toBe(DeploymentStatus::Deploying);
});

it('environment has many deployments', function () {
    $environment = Environment::factory()->create();

    Deployment::factory()->count(3)->create([
        'environment_id' => $environment->id,
    ]);

    expect($environment->deployments)->toHaveCount(3);
});

it('environment has latest deployment', function () {
    $environment = Environment::factory()->create();

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'created_at' => now()->subHour(),
    ]);

    $latest = Deployment::factory()->create([
        'environment_id' => $environment->id,
        'created_at' => now(),
    ]);

    expect($environment->fresh()->latestDeployment->id)->toBe($latest->id);
});
