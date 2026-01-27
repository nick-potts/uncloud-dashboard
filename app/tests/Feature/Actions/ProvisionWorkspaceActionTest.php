<?php

use App\Actions\ProvisionWorkspaceAction;
use App\Enums\ProvisioningStatus;
use App\Jobs\AddServerJob;
use App\Jobs\InitClusterJob;
use App\Models\Cluster;
use App\Models\SshKey;
use App\Models\Workspace;
use Illuminate\Support\Facades\Queue;

it('dispatches InitClusterJob for workspace without cluster', function () {
    Queue::fake();
    $workspace = Workspace::factory()->create();
    $sshKey = SshKey::factory()->create(['workspace_id' => $workspace->id]);

    app(ProvisionWorkspaceAction::class)(fake()->uuid(), $workspace, '10.0.0.1', $sshKey);

    Queue::assertPushed(InitClusterJob::class);
    Queue::assertNotPushed(AddServerJob::class);
});

it('dispatches AddServerJob for workspace with available cluster', function () {
    Queue::fake();
    $workspace = Workspace::factory()->create();
    Cluster::factory()->create(['workspace_id' => $workspace->id, 'status' => 'available']);
    $sshKey = SshKey::factory()->create(['workspace_id' => $workspace->id]);

    app(ProvisionWorkspaceAction::class)(fake()->uuid(), $workspace->fresh(), '10.0.0.1', $sshKey);

    Queue::assertPushed(AddServerJob::class);
    Queue::assertNotPushed(InitClusterJob::class);
});

it('creates provisioning record with Pending status', function () {
    Queue::fake();
    $workspace = Workspace::factory()->create();
    $sshKey = SshKey::factory()->create(['workspace_id' => $workspace->id]);
    $id = fake()->uuid();

    $provisioning = app(ProvisionWorkspaceAction::class)($id, $workspace, '10.0.0.1', $sshKey);

    expect($provisioning->id)->toBe($id)
        ->and($provisioning->status)->toBe(ProvisioningStatus::Pending)
        ->and($provisioning->workspace_id)->toBe($workspace->id);
});

it('rejects duplicate provisioning ID', function () {
    Queue::fake();
    $workspace = Workspace::factory()->create();
    $sshKey = SshKey::factory()->create(['workspace_id' => $workspace->id]);
    $id = fake()->uuid();

    app(ProvisionWorkspaceAction::class)($id, $workspace, '10.0.0.1', $sshKey);
    app(ProvisionWorkspaceAction::class)($id, $workspace, '10.0.0.2', $sshKey);
})->throws(InvalidArgumentException::class);
