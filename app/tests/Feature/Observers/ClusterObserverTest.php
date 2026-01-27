<?php

use App\Models\Cluster;
use App\Models\Workspace;
use Illuminate\Support\Facades\Event;

it('does not throw when cluster is created', function () {
    Event::fake();
    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->for($workspace)->create();
    expect($cluster)->toBeInstanceOf(Cluster::class);
});

it('does not throw when cluster is updated', function () {
    Event::fake();
    $workspace = Workspace::factory()->create();
    $cluster = Cluster::factory()->for($workspace)->create();
    $cluster->update(['name' => 'updated-name']);
    expect($cluster->fresh()->name)->toBe('updated-name');
});
