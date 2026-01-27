<?php

use App\Actions\UserCreateAction;
use App\Models\User;

it('creates user with correct attributes', function () {
    $user = app(UserCreateAction::class)('John Doe', 'john@example.com', 'password123');

    expect($user)->toBeInstanceOf(User::class)
        ->and($user->name)->toBe('John Doe')
        ->and($user->email)->toBe('john@example.com');
});

it('creates default workspace named after user', function () {
    $user = app(UserCreateAction::class)('Jane Doe', 'jane@example.com', 'password123');

    $workspace = $user->workspaces()->first();

    expect($workspace)->not->toBeNull()
        ->and($workspace->name)->toBe("Jane Doe's Workspace");
});

it('attaches user to workspace', function () {
    $user = app(UserCreateAction::class)('Bob Smith', 'bob@example.com', 'password123');

    $workspace = $user->workspaces()->first();

    expect($workspace->users)->toHaveCount(1)
        ->and($workspace->users->first()->id)->toBe($user->id);
});

it('sets default_workspace_id', function () {
    $user = app(UserCreateAction::class)('Alice Test', 'alice@example.com', 'password123');

    $workspace = $user->workspaces()->first();

    expect($user->fresh()->default_workspace_id)->toBe($workspace->id);
});
