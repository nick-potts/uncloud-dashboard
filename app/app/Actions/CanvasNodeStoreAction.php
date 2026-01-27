<?php

namespace App\Actions;

use App\Models\CanvasNode;
use App\Models\Service;

class CanvasNodeStoreAction
{
    public function __invoke(
        Service $service,
        ?string $id,
        int $x,
        int $y,
    ): CanvasNode {
        $attributes = [
            'canvasable_type' => Service::class,
            'canvasable_id' => $service->id,
            'x' => $x,
            'y' => $y,
        ];

        if ($id) {
            $attributes['id'] = $id;
        }

        return CanvasNode::query()->create($attributes);
    }
}
