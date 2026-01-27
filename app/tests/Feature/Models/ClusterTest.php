<?php

use App\Contracts\ClusterClient;
use App\Models\Cluster;
use App\Models\Server;
use App\Models\Workspace;

it('returns a client when api_url is set and status is available', function () {
    $cluster = Cluster::factory()->create([
        'api_url' => 'https://cluster.example.com',
        'status' => 'available',
    ]);

    expect($cluster->client())->toBeInstanceOf(ClusterClient::class);
});

it('returns null client when api_url is empty', function () {
    $cluster = Cluster::factory()->create([
        'api_url' => '',
        'status' => 'available',
    ]);

    expect($cluster->client())->toBeNull();
});

it('returns null client when status is not available', function () {
    $cluster = Cluster::factory()->pending()->create([
        'api_url' => 'https://cluster.example.com',
    ]);

    expect($cluster->client())->toBeNull();
});

it('reports available for available status', function () {
    $cluster = Cluster::factory()->create(['status' => 'available']);

    expect($cluster->isAvailable())->toBeTrue();
});

it('reports not available for other statuses', function () {
    $cluster = Cluster::factory()->pending()->create();

    expect($cluster->isAvailable())->toBeFalse();
});

it('hides api_key from serialization', function () {
    $cluster = Cluster::factory()->create();

    expect($cluster->toArray())->not->toHaveKey('api_key');
});

it('has many servers', function () {
    $cluster = Cluster::factory()->create();

    Server::factory()->count(2)->create(['cluster_id' => $cluster->id]);

    expect($cluster->servers)->toHaveCount(2);
});

it('belongs to workspace', function () {
    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->create(['workspace_id' => $workspace->id]);

    expect($cluster->workspace)->toBeInstanceOf(Workspace::class)
        ->and($cluster->workspace->id)->toBe($workspace->id);
});
