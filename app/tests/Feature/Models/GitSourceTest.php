<?php

use App\Contracts\ProvidesImage;
use App\Models\GitProvider;
use App\Models\GitSource;
use App\Models\Workspace;

it('creates a git source with repo config', function () {
    $gitSource = GitSource::factory()->create([
        'repo' => 'owner/repo',
        'branch' => 'main',
        'context' => './app',
        'dockerfile' => 'Dockerfile.prod',
    ]);

    expect($gitSource->repo)->toBe('owner/repo')
        ->and($gitSource->branch)->toBe('main')
        ->and($gitSource->context)->toBe('./app')
        ->and($gitSource->dockerfile)->toBe('Dockerfile.prod');
});

it('belongs to git provider', function () {
    $provider = GitProvider::factory()->create();
    $gitSource = GitSource::factory()->create([
        'workspace_id' => $provider->workspace_id,
        'git_provider_id' => $provider->id,
    ]);

    expect($gitSource->gitProvider->id)->toBe($provider->id);
});

it('belongs to workspace', function () {
    $workspace = Workspace::factory()->create();
    $gitSource = GitSource::factory()->create(['workspace_id' => $workspace->id]);

    expect($gitSource->workspace->id)->toBe($workspace->id);
});

it('has env vars for build time', function () {
    $gitSource = GitSource::factory()->create();

    $gitSource->envVars()->create([
        'key' => 'BUILD_ARG',
        'value' => 'some-value',
    ]);

    expect($gitSource->envVars)->toHaveCount(1)
        ->and($gitSource->envVars->first()->key)->toBe('BUILD_ARG');
});

it('implements ProvidesImage contract', function () {
    $gitSource = GitSource::factory()->create();

    expect($gitSource)->toBeInstanceOf(ProvidesImage::class);
});

it('throws exception when getting deployable image before build', function () {
    $gitSource = GitSource::factory()->create();

    $gitSource->getDeployableImage();
})->throws(RuntimeException::class, 'GitSource requires building before deployment');

it('stores build method', function () {
    $dockerfile = GitSource::factory()->create(['build_method' => 'dockerfile']);
    $railpack = GitSource::factory()->create(['build_method' => 'railpack']);

    expect($dockerfile->build_method)->toBe('dockerfile')
        ->and($railpack->build_method)->toBe('railpack');
});

it('stores wait for ci flag', function () {
    $withCi = GitSource::factory()->create(['wait_for_ci' => true]);
    $withoutCi = GitSource::factory()->create(['wait_for_ci' => false]);

    expect($withCi->wait_for_ci)->toBeTrue()
        ->and($withoutCi->wait_for_ci)->toBeFalse();
});

it('allows nullable dockerfile for railpack builds', function () {
    $gitSource = GitSource::factory()->create([
        'build_method' => 'railpack',
        'dockerfile' => null,
    ]);

    expect($gitSource->dockerfile)->toBeNull()
        ->and($gitSource->build_method)->toBe('railpack');
});
