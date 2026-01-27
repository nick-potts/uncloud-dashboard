<?php

use App\Models\CanvasNode;
use App\Models\Service;
use App\Models\User;
use App\Models\Workspace;

it('returns canvas nodes for user workspaces', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create();
    $user->workspaces()->attach($workspace);

    $service = Service::factory()->create(['workspace_id' => $workspace->id]);
    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
        'x' => 100,
        'y' => 200,
        'width' => 300,
        'height' => 150,
    ]);

    $response = $this->getJson('/api/v1/live/canvas-nodes');

    $response->assertSuccessful()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $canvasNode->id)
        ->assertJsonPath('0.x', 100)
        ->assertJsonPath('0.y', 200)
        ->assertJsonPath('0.width', 300)
        ->assertJsonPath('0.height', 150);
});

it('excludes canvas nodes from other workspaces', function () {
    $user = User::factory()->create();
    $userWorkspace = Workspace::factory()->create();
    $otherWorkspace = Workspace::factory()->create();
    $user->workspaces()->attach($userWorkspace);

    $userService = Service::factory()->create(['workspace_id' => $userWorkspace->id]);
    $otherService = Service::factory()->create(['workspace_id' => $otherWorkspace->id]);

    CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $userService->id,
    ]);
    CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $otherService->id,
    ]);

    $response = $this->getJson('/api/v1/live/canvas-nodes');

    $response->assertSuccessful()
        ->assertJsonCount(1);
});

it('returns empty array when no canvas nodes exist', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create();
    $user->workspaces()->attach($workspace);

    $response = $this->getJson('/api/v1/live/canvas-nodes');

    $response->assertSuccessful()
        ->assertJsonCount(0);
});
