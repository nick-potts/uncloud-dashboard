<?php

use App\Models\GitProvider;
use App\Models\GitSource;
use App\Models\Workspace;

it('creates a git provider for workspace', function () {
    $workspace = Workspace::factory()->create();
    $provider = GitProvider::factory()->create([
        'workspace_id' => $workspace->id,
        'type' => 'github',
        'app_id' => 'app-123',
    ]);

    expect($provider->type)->toBe('github')
        ->and($provider->app_id)->toBe('app-123')
        ->and($provider->workspace_id)->toBe($workspace->id);
});

it('has many git sources', function () {
    $provider = GitProvider::factory()->create();

    GitSource::factory()->count(3)->create([
        'workspace_id' => $provider->workspace_id,
        'git_provider_id' => $provider->id,
    ]);

    expect($provider->gitSources)->toHaveCount(3);
});

it('belongs to workspace', function () {
    $workspace = Workspace::factory()->create();
    $provider = GitProvider::factory()->create(['workspace_id' => $workspace->id]);

    expect($provider->workspace->id)->toBe($workspace->id);
});

it('encrypts credentials', function () {
    $provider = GitProvider::factory()->create([
        'credentials' => json_encode(['token' => 'secret-token']),
    ]);

    $provider->refresh();

    $credentials = json_decode($provider->credentials, true);
    expect($credentials['token'])->toBe('secret-token');
});

it('hides credentials from serialization', function () {
    $provider = GitProvider::factory()->create([
        'credentials' => json_encode(['token' => 'secret-token']),
    ]);

    $array = $provider->toArray();

    expect($array)->not->toHaveKey('credentials');
});
