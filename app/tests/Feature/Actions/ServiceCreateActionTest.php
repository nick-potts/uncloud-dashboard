<?php

use App\Actions\ServiceCreateAction;
use App\Models\Environment;

it('creates a service with default values when no name provided', function () {
    $environment = Environment::factory()->create();

    $service = app(ServiceCreateAction::class)($environment);

    expect($service->replicas)->toBe(1)
        ->and($service->name)->toBeString()->not->toBeEmpty();
});

it('creates a service with the given name', function () {
    $environment = Environment::factory()->create();

    $service = app(ServiceCreateAction::class)($environment, 'my-service');

    expect($service->name)->toBe('my-service');
});

it('associates the service with the environment hierarchy', function () {
    $environment = Environment::factory()->create();

    $service = app(ServiceCreateAction::class)($environment);

    expect($service->workspace_id)->toBe($environment->workspace_id)
        ->and($service->project_id)->toBe($environment->project_id)
        ->and($service->environment_id)->toBe($environment->id);
});
