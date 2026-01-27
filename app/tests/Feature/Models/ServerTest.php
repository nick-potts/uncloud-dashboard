<?php

use App\Enums\MembershipState;
use App\Models\Cluster;
use App\Models\Server;

it('prefers public_ip for host attribute', function () {
    $server = Server::factory()->create([
        'public_ip' => '1.2.3.4',
        'management_ip' => '10.0.0.1',
    ]);

    expect($server->host)->toBe('1.2.3.4');
});

it('falls back to management_ip when public_ip is null', function () {
    $server = Server::factory()->create([
        'public_ip' => null,
        'management_ip' => '10.0.0.1',
    ]);

    expect($server->host)->toBe('10.0.0.1');
});

it('returns null host when both IPs are null', function () {
    $server = Server::factory()->create([
        'public_ip' => null,
        'management_ip' => null,
    ]);

    expect($server->host)->toBeNull();
});

it('casts status to MembershipState enum', function () {
    $server = Server::factory()->create(['status' => MembershipState::Up]);

    expect($server->status)->toBe(MembershipState::Up);
});

it('belongs to cluster', function () {
    $cluster = Cluster::factory()->create();
    $server = Server::factory()->create(['cluster_id' => $cluster->id]);

    expect($server->cluster)->toBeInstanceOf(Cluster::class)
        ->and($server->cluster->id)->toBe($cluster->id);
});
