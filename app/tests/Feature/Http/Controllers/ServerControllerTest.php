<?php

use App\Models\Cluster;
use App\Models\Server;
use App\Models\SshKey;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    User::factory()->create();
});

it('returns empty collection when workspace has no cluster', function () {
    $workspace = Workspace::factory()->create();

    $response = $this->getJson("/api/v1/workspaces/{$workspace->id}/servers");

    $response->assertOk()
        ->assertJsonCount(0);
});

it('returns empty collection when cluster client is null', function () {
    $workspace = Workspace::factory()->create();
    Cluster::factory()->pending()->create([
        'workspace_id' => $workspace->id,
    ]);

    $response = $this->getJson("/api/v1/workspaces/{$workspace->id}/servers");

    $response->assertOk()
        ->assertJsonCount(0);
});

it('validates required id field on update', function () {
    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->create(['workspace_id' => $workspace->id]);
    $server = Server::factory()->create(['cluster_id' => $cluster->id]);

    $response = $this->postJson("/api/v1/workspaces/{$workspace->id}/servers/{$server->id}/update", []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['id']);
});

it('creates provisioning when updating a server', function () {
    Queue::fake();

    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->create(['workspace_id' => $workspace->id]);
    $sshKey = SshKey::factory()->create(['workspace_id' => $workspace->id]);
    $server = Server::factory()->create([
        'cluster_id' => $cluster->id,
        'ssh_key_id' => $sshKey->id,
    ]);

    $provisioningId = fake()->uuid();

    $response = $this->postJson("/api/v1/workspaces/{$workspace->id}/servers/{$server->id}/update", [
        'id' => $provisioningId,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('id', $provisioningId);

    expect(\App\Models\Provisioning::find($provisioningId))->not->toBeNull();
});
