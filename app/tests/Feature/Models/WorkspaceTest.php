<?php

use App\Models\Cluster;
use App\Models\Project;
use App\Models\Provisioning;
use App\Models\Service;
use App\Models\SshKey;
use App\Models\User;
use App\Models\Workspace;

it('has one cluster', function () {
    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->create(['workspace_id' => $workspace->id]);

    expect($workspace->cluster)->toBeInstanceOf(Cluster::class)
        ->and($workspace->cluster->id)->toBe($cluster->id);
});

it('has many projects', function () {
    $workspace = Workspace::factory()->create();
    Project::factory()->count(2)->create(['workspace_id' => $workspace->id]);

    expect($workspace->projects)->toHaveCount(2);
});

it('has many services', function () {
    $workspace = Workspace::factory()->create();
    Service::factory()->count(2)->create(['workspace_id' => $workspace->id]);

    expect($workspace->services)->toHaveCount(2);
});

it('has many ssh keys', function () {
    $workspace = Workspace::factory()->create();
    SshKey::factory()->count(2)->create(['workspace_id' => $workspace->id]);

    expect($workspace->sshKeys)->toHaveCount(2);
});

it('has many provisionings', function () {
    $workspace = Workspace::factory()->create();
    Provisioning::factory()->count(2)->create(['workspace_id' => $workspace->id]);

    expect($workspace->provisionings)->toHaveCount(2);
});

it('has many-to-many users', function () {
    $workspace = Workspace::factory()->create();
    $users = User::factory()->count(2)->create();

    $workspace->users()->attach($users->pluck('id'));

    expect($workspace->fresh()->users)->toHaveCount(2);
});
