<?php

use App\Actions\CanvasNodeStoreAction;
use App\Models\CanvasNode;
use App\Models\Service;

it('creates canvas node with coordinates for a service', function () {
    $service = Service::factory()->create();

    $node = app(CanvasNodeStoreAction::class)($service, null, 100, 200);

    expect($node)->toBeInstanceOf(CanvasNode::class)
        ->and($node->x)->toBe(100)
        ->and($node->y)->toBe(200)
        ->and($node->canvasable_id)->toBe($service->id);
});

it('accepts optional client-provided UUID', function () {
    $service = Service::factory()->create();
    $customId = fake()->uuid();

    $node = app(CanvasNodeStoreAction::class)($service, $customId, 50, 75);

    expect($node->id)->toBe($customId);
});

it('creates correct polymorphic relationship', function () {
    $service = Service::factory()->create();

    $node = app(CanvasNodeStoreAction::class)($service, null, 0, 0);

    expect($node->canvasable_type)->toBe(Service::class)
        ->and($node->canvasable_id)->toBe($service->id);
});

it('generates UUID when none provided', function () {
    $service = Service::factory()->create();

    $node = app(CanvasNodeStoreAction::class)($service, null, 10, 20);

    expect($node->id)->toBeString()->not->toBeEmpty();
});
