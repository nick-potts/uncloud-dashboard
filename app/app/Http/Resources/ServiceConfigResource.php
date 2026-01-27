<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Data\Cluster\ServiceConfig */
class ServiceConfigResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'image' => $this->image,
            'replicas' => $this->replicas,
            /** @var array<string, string> */
            'env' => $this->env,
            /** @var array<string, string> */
            'labels' => $this->labels,
            'ports' => PortConfigResource::collection($this->ports),
            'volumes' => VolumeConfigResource::collection($this->volumes),
        ];
    }
}
