<?php

use App\Models\EnvVar;
use App\Models\GitSource;
use App\Models\Service;

it('morphs to service', function () {
    $service = Service::factory()->create();
    $envVar = EnvVar::factory()->create([
        'env_varable_type' => Service::class,
        'env_varable_id' => $service->id,
    ]);

    expect($envVar->envVarable)->toBeInstanceOf(Service::class)
        ->and($envVar->getEnvVarable()->id)->toBe($service->id);
});

it('morphs to git source', function () {
    $gitSource = GitSource::factory()->create();
    $envVar = EnvVar::factory()->create([
        'env_varable_type' => GitSource::class,
        'env_varable_id' => $gitSource->id,
    ]);

    expect($envVar->envVarable)->toBeInstanceOf(GitSource::class)
        ->and($envVar->envVarable->id)->toBe($gitSource->id);
});

it('stores key value pairs', function () {
    $envVar = EnvVar::factory()->create([
        'key' => 'API_KEY',
        'value' => 'secret-123',
    ]);

    expect($envVar->key)->toBe('API_KEY')
        ->and($envVar->value)->toBe('secret-123');
});

it('can be marked as sealed', function () {
    $envVar = EnvVar::factory()->sealed()->create();

    expect($envVar->sealed)->toBeTrue();
});

it('defaults to not sealed', function () {
    $envVar = EnvVar::factory()->create();

    expect($envVar->sealed)->toBeFalse();
});
