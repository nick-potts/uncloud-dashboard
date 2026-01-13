<?php

namespace App\Http\Resources;

use App\Enums\ProvisioningStatus;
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
            'workspace_id' => (string) $this->workspace_id,
            'name' => $this->name,
            'host' => $this->host,
            'provisioning_status' => $this->latestProvisioning?->status,
            'provisioning_started_at' => $this->latestProvisioning?->started_at,
            'provisioning_completed_at' => $this->latestProvisioning?->completed_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
