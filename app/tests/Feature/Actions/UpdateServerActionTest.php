<?php

use App\Actions\UpdateServerAction;
use App\Enums\ProvisioningStatus;
use App\Jobs\UpdateServerJob;
use App\Models\Cluster;
use App\Models\Server;
use App\Models\SshKey;
use App\Models\Workspace;
use Illuminate\Support\Facades\Queue;

it('creates provisioning and dispatches UpdateServerJob', function () {
    Queue::fake();
    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->create(['workspace_id' => $workspace->id]);
    $sshKey = SshKey::factory()->create(['workspace_id' => $workspace->id]);
    $server = Server::factory()->create(['cluster_id' => $cluster->id]);
    $id = fake()->uuid();

    $provisioning = app(UpdateServerAction::class)($id, $server, $sshKey);

    expect($provisioning->id)->toBe($id)
        ->and($provisioning->status)->toBe(ProvisioningStatus::Pending);
    Queue::assertPushed(UpdateServerJob::class);
});

it('falls back to server existing SSH key when none provided', function () {
    Queue::fake();
    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->create(['workspace_id' => $workspace->id]);
    $sshKey = SshKey::factory()->create(['workspace_id' => $workspace->id]);
    $server = Server::factory()->withSshKey($sshKey)->create(['cluster_id' => $cluster->id]);

    $provisioning = app(UpdateServerAction::class)(fake()->uuid(), $server);

    expect($provisioning)->not->toBeNull();
    Queue::assertPushed(UpdateServerJob::class);
});

it('errors when no SSH key available', function () {
    Queue::fake();
    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->create(['workspace_id' => $workspace->id]);
    $server = Server::factory()->create(['cluster_id' => $cluster->id, 'ssh_key_id' => null]);

    app(UpdateServerAction::class)(fake()->uuid(), $server);
})->throws(InvalidArgumentException::class);
