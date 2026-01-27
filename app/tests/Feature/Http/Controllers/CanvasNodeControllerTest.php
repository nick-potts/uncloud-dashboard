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
    $x = 100;
    $y = 200;

    $response = $this->postJson("/api/v1/services/{$service->id}/canvas-nodes", [
        'x' => $x,
        'y' => $y,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('x', $x)
        ->assertJsonPath('y', $y);

    expect(CanvasNode::count())->toBe(1);
});

it('creates a canvas node with client-provided uuid', function () {
    $service = Service::factory()->create();
    $clientUuid = \Illuminate\Support\Str::uuid()->toString();
    $x = 500;
    $y = 600;

    $response = $this->postJson("/api/v1/services/{$service->id}/canvas-nodes", [
        'id' => $clientUuid,
        'x' => $x,
        'y' => $y,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('id', $clientUuid)
        ->assertJsonPath('x', $x)
        ->assertJsonPath('y', $y);

    expect(CanvasNode::count())->toBe(1);
});

it('shows a single canvas node', function () {
    $service = Service::factory()->create();
    $x = 100;
    $y = 200;
    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
        'x' => $x,
        'y' => $y,
    ]);

    $response = $this->getJson("/api/v1/canvas-nodes/{$canvasNode->id}");

    $response->assertSuccessful()
        ->assertJsonPath('id', $canvasNode->id)
        ->assertJsonPath('x', $x)
        ->assertJsonPath('y', $y);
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

    $newX = 500;
    $newY = 600;

    $response = $this->patchJson("/api/v1/canvas-nodes/{$canvasNode->id}", [
        'x' => $newX,
        'y' => $newY,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('x', $newX)
        ->assertJsonPath('y', $newY);

    $canvasNode->refresh();
    expect($canvasNode->x)->toBe($newX)
        ->and($canvasNode->y)->toBe($newY);
});

it('partially updates a canvas node', function () {
    $service = Service::factory()->create();
    $initialY = 200;
    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
        'x' => 100,
        'y' => $initialY,
    ]);

    $newX = 999;

    $response = $this->patchJson("/api/v1/canvas-nodes/{$canvasNode->id}", [
        'x' => $newX,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('x', $newX)
        ->assertJsonPath('y', $initialY);
});

it('casts float values to integers when updating', function () {
    $service = Service::factory()->create();
    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
    ]);

    $inputX = 123.7;
    $inputY = 456.3;
    $expectedX = 123;
    $expectedY = 456;

    $response = $this->patchJson("/api/v1/canvas-nodes/{$canvasNode->id}", [
        'x' => $inputX,
        'y' => $inputY,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('x', $expectedX)
        ->assertJsonPath('y', $expectedY);
});

it('casts float values to integers when creating', function () {
    $service = Service::factory()->create();

    $inputX = 100.8;
    $inputY = 200.2;
    $expectedX = 100;
    $expectedY = 200;

    $response = $this->postJson("/api/v1/services/{$service->id}/canvas-nodes", [
        'x' => $inputX,
        'y' => $inputY,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('x', $expectedX)
        ->assertJsonPath('y', $expectedY);
});
