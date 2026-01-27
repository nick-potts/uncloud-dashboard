<?php

namespace App\Http\Resources;

use App\Enums\CanvasableType;
use App\Enums\NodeDimentions;
use App\Models\CanvasNode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CanvasNode */
class CanvasNodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            /** @var CanvasableType $type */
            'type' => $this->canvasable->type(),
            'canvasable_id' => (string) $this->canvasable_id,
            'x' => $this->x,
            'y' => $this->y,
            /** @var NodeDimentions $height */
            'height' => $this->canvasable->height(),
            /** @var NodeDimentions $width */
            'width' => $this->canvasable->width(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
