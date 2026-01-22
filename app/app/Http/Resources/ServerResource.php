<?php

namespace App\Http\Resources;

use App\Data\Cluster\MachineConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MachineConfig */
class ServerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'public_ip' => $this->publicIp,
            'management_ip' => $this->managementIp,
            'subnet' => $this->subnet,
            'status' => $this->status,
        ];
    }
}
