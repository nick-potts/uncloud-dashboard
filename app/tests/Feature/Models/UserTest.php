<?php

use App\Models\User;
use App\Models\Workspace;

it('hashes password', function () {
    $user = User::factory()->create(['password' => 'plain-text-password']);

    expect($user->password)->not->toBe('plain-text-password');
});

it('has many-to-many workspaces relationship', function () {
    $user = User::factory()->create();

    expect($user->workspaces)->toHaveCount(1);

    $extraWorkspace = Workspace::factory()->create();
    $user->workspaces()->attach($extraWorkspace);

    expect($user->fresh()->workspaces)->toHaveCount(2);
});

it('has default workspace relationship', function () {
    $user = User::factory()->create();

    expect($user->defaultWorkspace)->toBeInstanceOf(Workspace::class);
});

it('hides password from serialization', function () {
    $user = User::factory()->create();

    expect($user->toArray())->not->toHaveKey('password');
});

it('hides remember_token from serialization', function () {
    $user = User::factory()->create();

    expect($user->toArray())->not->toHaveKey('remember_token');
});
