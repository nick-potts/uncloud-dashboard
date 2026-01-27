<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Data\Cluster\PortConfig */
class PortConfigResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'container_port' => $this->container_port,
            'protocol' => $this->protocol,
            'hostname' => $this->hostname,
            'published_port' => $this->published_port,
        ];
    }
}
