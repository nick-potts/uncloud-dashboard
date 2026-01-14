<?php

use App\Contracts\ProvidesImage;
use App\Models\Image;
use App\Models\Workspace;

it('creates an image with registry, repository, tag', function () {
    $image = Image::factory()->create([
        'registry' => 'ghcr.io',
        'repository' => 'myuser/myapp',
        'tag' => 'v1.2.3',
    ]);

    expect($image->registry)->toBe('ghcr.io')
        ->and($image->repository)->toBe('myuser/myapp')
        ->and($image->tag)->toBe('v1.2.3');
});

it('returns deployable image string with registry', function () {
    $image = Image::factory()->create([
        'registry' => 'ghcr.io',
        'repository' => 'myuser/myapp',
        'tag' => 'v1.2.3',
    ]);

    expect($image->getDeployableImage())->toBe('ghcr.io/myuser/myapp:v1.2.3');
});

it('returns deployable image string for docker hub without registry', function () {
    $image = Image::factory()->create([
        'registry' => null,
        'repository' => 'nginx',
        'tag' => 'latest',
    ]);

    expect($image->getDeployableImage())->toBe('nginx:latest');
});

it('belongs to workspace', function () {
    $workspace = Workspace::factory()->create();
    $image = Image::factory()->create(['workspace_id' => $workspace->id]);

    expect($image->workspace->id)->toBe($workspace->id);
});

it('implements ProvidesImage contract', function () {
    $image = Image::factory()->create();

    expect($image)->toBeInstanceOf(ProvidesImage::class);
});

it('encrypts credentials', function () {
    $image = Image::factory()->create([
        'credentials' => json_encode(['username' => 'user', 'password' => 'secret']),
    ]);

    $image->refresh();

    $credentials = json_decode($image->credentials, true);
    expect($credentials['username'])->toBe('user')
        ->and($credentials['password'])->toBe('secret');
});

it('hides credentials from serialization', function () {
    $image = Image::factory()->create([
        'credentials' => json_encode(['username' => 'user', 'password' => 'secret']),
    ]);

    $array = $image->toArray();

    expect($array)->not->toHaveKey('credentials');
});
