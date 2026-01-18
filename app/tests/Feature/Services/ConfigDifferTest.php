<?php

use App\Data\Service\ServiceConfigSnapshot;
use App\Services\ConfigDiffer;

it('returns empty array when from is null', function () {
    $differ = new ConfigDiffer;

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff(null, $to);

    expect($changes)->toBe([]);
});

it('detects image change as modified', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:1.0',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:2.0',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('image')
        ->and($changes[0]->type)->toBe('modified')
        ->and($changes[0]->from)->toBe('nginx:1.0')
        ->and($changes[0]->to)->toBe('nginx:2.0');
});

it('detects image added when from is null', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: null,
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('image')
        ->and($changes[0]->type)->toBe('added')
        ->and($changes[0]->from)->toBeNull()
        ->and($changes[0]->to)->toBe('nginx:latest');
});

it('detects image removed when to is null', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: null,
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('image')
        ->and($changes[0]->type)->toBe('removed')
        ->and($changes[0]->from)->toBe('nginx:latest')
        ->and($changes[0]->to)->toBeNull();
});

it('detects replicas change', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 3,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('replicas')
        ->and($changes[0]->type)->toBe('modified')
        ->and($changes[0]->from)->toBe(1)
        ->and($changes[0]->to)->toBe(3);
});

it('detects added env var', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: ['APP_ENV' => 'production'],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('env.APP_ENV')
        ->and($changes[0]->type)->toBe('added')
        ->and($changes[0]->from)->toBeNull()
        ->and($changes[0]->to)->toBe('production');
});

it('detects modified env var', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: ['APP_ENV' => 'staging'],
        labels: [],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: ['APP_ENV' => 'production'],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('env.APP_ENV')
        ->and($changes[0]->type)->toBe('modified')
        ->and($changes[0]->from)->toBe('staging')
        ->and($changes[0]->to)->toBe('production');
});

it('detects removed env var', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: ['APP_ENV' => 'production'],
        labels: [],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('env.APP_ENV')
        ->and($changes[0]->type)->toBe('removed')
        ->and($changes[0]->from)->toBe('production')
        ->and($changes[0]->to)->toBeNull();
});

it('detects multiple env var changes', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: ['APP_ENV' => 'staging', 'DEBUG' => 'true'],
        labels: [],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: ['APP_ENV' => 'production', 'LOG_LEVEL' => 'info'],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    $changesByField = collect($changes)->keyBy('field');

    expect($changes)->toHaveCount(3)
        ->and($changesByField->get('env.APP_ENV')->type)->toBe('modified')
        ->and($changesByField->get('env.DEBUG')->type)->toBe('removed')
        ->and($changesByField->get('env.LOG_LEVEL')->type)->toBe('added');
});

it('detects added label', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: ['app' => 'web'],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('labels.app')
        ->and($changes[0]->type)->toBe('added')
        ->and($changes[0]->to)->toBe('web');
});

it('detects modified label', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: ['app' => 'api'],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: ['app' => 'web'],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('labels.app')
        ->and($changes[0]->type)->toBe('modified')
        ->and($changes[0]->from)->toBe('api')
        ->and($changes[0]->to)->toBe('web');
});

it('detects removed label', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: ['app' => 'web'],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('labels.app')
        ->and($changes[0]->type)->toBe('removed')
        ->and($changes[0]->from)->toBe('web')
        ->and($changes[0]->to)->toBeNull();
});

it('detects added endpoint by port', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [
            ['container_port' => 80, 'hostname' => 'api.example.com'],
        ],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('httpEndpoints.80')
        ->and($changes[0]->type)->toBe('added')
        ->and($changes[0]->from)->toBeNull()
        ->and($changes[0]->to)->toBe(['container_port' => 80, 'hostname' => 'api.example.com']);
});

it('detects modified endpoint hostname', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [
            ['container_port' => 80, 'hostname' => 'old.example.com'],
        ],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [
            ['container_port' => 80, 'hostname' => 'new.example.com'],
        ],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('httpEndpoints.80')
        ->and($changes[0]->type)->toBe('modified')
        ->and($changes[0]->from['hostname'])->toBe('old.example.com')
        ->and($changes[0]->to['hostname'])->toBe('new.example.com');
});

it('detects removed endpoint', function () {
    $differ = new ConfigDiffer;

    $from = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [
            ['container_port' => 80, 'hostname' => 'api.example.com'],
        ],
    );

    $to = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 1,
        env: [],
        labels: [],
        httpEndpoints: [],
    );

    $changes = $differ->diff($from, $to);

    expect($changes)->toHaveCount(1)
        ->and($changes[0]->field)->toBe('httpEndpoints.80')
        ->and($changes[0]->type)->toBe('removed')
        ->and($changes[0]->from)->toBe(['container_port' => 80, 'hostname' => 'api.example.com'])
        ->and($changes[0]->to)->toBeNull();
});

it('returns empty array when configs are identical', function () {
    $differ = new ConfigDiffer;

    $config = new ServiceConfigSnapshot(
        image: 'nginx:latest',
        replicas: 2,
        env: ['APP_ENV' => 'production'],
        labels: ['app' => 'web'],
        httpEndpoints: [
            ['container_port' => 80, 'hostname' => 'api.example.com'],
        ],
    );

    $changes = $differ->diff($config, $config);

    expect($changes)->toBe([]);
});
