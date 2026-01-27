<?php

use App\Models\CanvasNode;
use App\Models\Service;

it('morphs to canvasable as Service', function () {
    $service = Service::factory()->create();

    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
    ]);

    expect($canvasNode->canvasable)->toBeInstanceOf(Service::class)
        ->and($canvasNode->canvasable->id)->toBe($service->id);
});

it('has correct canvasable_type and canvasable_id', function () {
    $service = Service::factory()->create();

    $canvasNode = CanvasNode::factory()->create([
        'canvasable_type' => Service::class,
        'canvasable_id' => $service->id,
    ]);

    expect($canvasNode->canvasable_type)->toBe(Service::class)
        ->and($canvasNode->canvasable_id)->toBe($service->id);
});
