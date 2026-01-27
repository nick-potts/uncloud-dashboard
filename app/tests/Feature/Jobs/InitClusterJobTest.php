<?php

use App\Enums\ProvisioningStatus;
use App\Jobs\InitClusterJob;
use App\Models\Cluster;
use App\Models\Provisioning;
use App\Models\Workspace;

test('fails when cluster already exists', function () {
    $workspace = Workspace::factory()->create();
    Cluster::factory()->for($workspace)->create();
    $provisioning = Provisioning::factory()->for($workspace)->create();

    $job = new InitClusterJob(
        provisioning: $provisioning,
        host: '1.2.3.4',
        sshPrivateKey: 'fake-key',
        sshUser: 'root',
    );

    $job->handle();

    expect($provisioning->fresh()->status)->toBe(ProvisioningStatus::Failed)
        ->and($provisioning->fresh()->error_message)->toBe('Cluster already exists for this workspace.');
});

test('fails when another provisioning is already in progress', function () {
    $workspace = Workspace::factory()->create();
    Provisioning::factory()->for($workspace)->create([
        'status' => ProvisioningStatus::Pending,
    ]);

    $provisioning = Provisioning::factory()->for($workspace)->create();

    $job = new InitClusterJob(
        provisioning: $provisioning,
        host: '1.2.3.4',
        sshPrivateKey: 'fake-key',
        sshUser: 'root',
    );

    $job->handle();

    expect($provisioning->fresh()->status)->toBe(ProvisioningStatus::Failed)
        ->and($provisioning->fresh()->error_message)->toBe('Another cluster initialization is already in progress.');
});
