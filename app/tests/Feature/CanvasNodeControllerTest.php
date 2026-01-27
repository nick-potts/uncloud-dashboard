<?php

use App\Models\CanvasNode;
use App\Models\Service;
use App\Models\User;

beforeEach(function () {
    User::factory()->create();
});

it('lists canvas nodes for a service', function () {
    $service = Service::factory()->create();
    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
    ]);

    $response = $this->getJson("/api/v1/services/{$service->id}/canvas-nodes");

    $response->assertSuccessful()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $canvasNode->id);
});

it('creates a canvas node for a service', function () {
    $service = Service::factory()->create();

    $response = $this->postJson("/api/v1/services/{$service->id}/canvas-nodes", [
        'x' => 100,
        'y' => 200,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('x', 100)
        ->assertJsonPath('y', 200)
        ->assertJsonPath('width', 120)
        ->assertJsonPath('height', 80);

    expect(CanvasNode::count())->toBe(1);
});

it('creates a canvas node with client-provided uuid', function () {
    $service = Service::factory()->create();
    $clientUuid = \Illuminate\Support\Str::uuid()->toString();

    $response = $this->postJson("/api/v1/services/{$service->id}/canvas-nodes", [
        'id' => $clientUuid,
        'x' => 500,
        'y' => 600,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('id', $clientUuid)
        ->assertJsonPath('x', 500)
        ->assertJsonPath('y', 600)
        ->assertJsonPath('width', 120)
        ->assertJsonPath('height', 80);

    expect(CanvasNode::count())->toBe(1);
});

it('shows a single canvas node', function () {
    $service = Service::factory()->create();
    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
        'x' => 100,
        'y' => 200,
    ]);

    $response = $this->getJson("/api/v1/canvas-nodes/{$canvasNode->id}");

    $response->assertSuccessful()
        ->assertJsonPath('id', $canvasNode->id)
        ->assertJsonPath('x', 100)
        ->assertJsonPath('y', 200);
});

it('validates required fields when creating canvas node', function () {
    $service = Service::factory()->create();

    $response = $this->postJson("/api/v1/services/{$service->id}/canvas-nodes", []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['x', 'y']);
});

it('updates a canvas node', function () {
    $service = Service::factory()->create();
    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
        'x' => 100,
        'y' => 200,
    ]);

    $response = $this->patchJson("/api/v1/canvas-nodes/{$canvasNode->id}", [
        'x' => 500,
        'y' => 600,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('x', 500)
        ->assertJsonPath('y', 600)
        ->assertJsonPath('width', 120)
        ->assertJsonPath('height', 80);

    $canvasNode->refresh();
    expect($canvasNode->x)->toBe(500)
        ->and($canvasNode->y)->toBe(600);
});

it('partially updates a canvas node', function () {
    $service = Service::factory()->create();
    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
        'x' => 100,
        'y' => 200,
    ]);

    $response = $this->patchJson("/api/v1/canvas-nodes/{$canvasNode->id}", [
        'x' => 999,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('x', 999)
        ->assertJsonPath('y', 200)
        ->assertJsonPath('width', 120)
        ->assertJsonPath('height', 80);
});

it('casts float values to integers when updating', function () {
    $service = Service::factory()->create();
    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
    ]);

    $response = $this->patchJson("/api/v1/canvas-nodes/{$canvasNode->id}", [
        'x' => 123.7,
        'y' => 456.3,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('x', 123)
        ->assertJsonPath('y', 456);
});

it('casts float values to integers when creating', function () {
    $service = Service::factory()->create();

    $response = $this->postJson("/api/v1/services/{$service->id}/canvas-nodes", [
        'x' => 100.8,
        'y' => 200.2,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('x', 100)
        ->assertJsonPath('y', 200);
});
