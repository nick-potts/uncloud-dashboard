<?php

use App\Enums\ProvisioningStatus;
use App\Jobs\AddServerJob;
use App\Models\Cluster;
use App\Models\Workspace;

test('add server job fails when no cluster available', function () {
    $workspace = Workspace::factory()->create();

    $provisioning = $workspace->provisionings()->create([
        'status' => ProvisioningStatus::Pending,
    ]);

    $job = new AddServerJob(
        provisioning: $provisioning,
        host: '192.168.1.100',
        sshPrivateKey: 'fake-ssh-key',
        sshUser: 'ubuntu',
    );

    $job->handle();

    $provisioning->refresh();

    expect($provisioning->status)->toBe(ProvisioningStatus::Failed);
    expect($provisioning->error_message)->toBe('No cluster available for this workspace.');
});

test('add server job fails when cluster is not available', function () {
    $workspace = Workspace::factory()->create();
    Cluster::factory()->for($workspace)->unavailable()->create();

    $provisioning = $workspace->provisionings()->create([
        'status' => ProvisioningStatus::Pending,
    ]);

    $job = new AddServerJob(
        provisioning: $provisioning,
        host: '192.168.1.100',
        sshPrivateKey: 'fake-ssh-key',
        sshUser: 'ubuntu',
    );

    $job->handle();

    $provisioning->refresh();

    expect($provisioning->status)->toBe(ProvisioningStatus::Failed);
    expect($provisioning->error_message)->toBe('No cluster available for this workspace.');
});
