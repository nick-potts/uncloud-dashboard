<?php

namespace App\Http\Resources;

use App\Models\Server;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Server */
class ServerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'machine_id' => (string) $this->machine_id,
            'cluster_id' => (string) $this->cluster_id,
            'name' => (string) $this->name,
            /** @var string|null */
            'public_ip' => $this->public_ip,
            /** @var string|null */
            'management_ip' => $this->management_ip,
            /** @var string|null */
            'subnet' => $this->subnet,
            'status' => (string) $this->status,
            /** @var string|null */
            'ssh_key_id' => $this->ssh_key_id,
            'ssh_user' => (string) $this->ssh_user,
            /** @var \Illuminate\Support\Carbon|null */
            'created_at' => $this->created_at,
            /** @var \Illuminate\Support\Carbon|null */
            'updated_at' => $this->updated_at,
        ];
    }
}
