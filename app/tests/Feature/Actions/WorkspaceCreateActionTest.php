<?php

use App\Actions\WorkspaceCreateAction;
use App\Models\User;

it('creates workspace', function () {
    $workspace = app(WorkspaceCreateAction::class)('Test Workspace');

    expect($workspace->exists)->toBeTrue()
        ->and($workspace->name)->toBe('Test Workspace');
});

it('uses provided name', function () {
    $workspace = app(WorkspaceCreateAction::class)('My Workspace');

    expect($workspace->name)->toBe('My Workspace');
});

it('uses Default Workspace when name is null', function () {
    $workspace = app(WorkspaceCreateAction::class)();

    expect($workspace->name)->toBe('Default Workspace');
});

it('attaches user when provided', function () {
    $user = User::factory()->create();

    $workspace = app(WorkspaceCreateAction::class)('Team Workspace', $user);

    expect($workspace->users)->toHaveCount(1)
        ->and($workspace->users->first()->id)->toBe($user->id);
});

it('does not attach user when null', function () {
    $workspace = app(WorkspaceCreateAction::class)('Solo Workspace');

    expect($workspace->users)->toHaveCount(0);
});
