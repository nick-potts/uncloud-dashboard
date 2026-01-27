<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Data\Cluster\VolumeConfig */
class VolumeConfigResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'container_path' => $this->container_path,
            'type' => $this->type,
            'host_path' => $this->host_path,
            'volume_name' => $this->volume_name,
            'tmpfs_size' => $this->tmpfs_size,
            'read_only' => $this->read_only,
        ];
    }
}
