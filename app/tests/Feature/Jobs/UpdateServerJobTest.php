<?php

use App\Enums\ProvisioningStatus;
use App\Jobs\UpdateServerJob;
use App\Models\Cluster;
use App\Models\Server;
use App\Models\SshKey;
use App\Models\Workspace;

test('update server job fails when cluster is not available', function () {
    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->for($workspace)->state(['status' => 'unavailable'])->create();
    $sshKey = SshKey::factory()->for($workspace)->create();
    $server = Server::factory()->for($cluster)->create();

    $provisioning = $workspace->provisionings()->create([
        'status' => ProvisioningStatus::Pending,
    ]);

    $job = new UpdateServerJob(
        provisioning: $provisioning,
        server: $server,
        sshKey: $sshKey,
    );

    $job->handle();

    $provisioning->refresh();

    expect($provisioning->status)->toBe(ProvisioningStatus::Failed);
    expect($provisioning->error_message)->toBe('Cluster is not available.');
});

test('update server job fails when server has no ip address', function () {
    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->for($workspace)->create();
    $sshKey = SshKey::factory()->for($workspace)->create();
    $server = Server::factory()->for($cluster)->state([
        'public_ip' => null,
        'management_ip' => null,
    ])->create();

    $provisioning = $workspace->provisionings()->create([
        'status' => ProvisioningStatus::Pending,
    ]);

    $job = new UpdateServerJob(
        provisioning: $provisioning,
        server: $server,
        sshKey: $sshKey,
    );

    $job->handle();

    $provisioning->refresh();

    expect($provisioning->status)->toBe(ProvisioningStatus::Failed);
    expect($provisioning->error_message)->toBe('Server has no IP address configured.');
});
