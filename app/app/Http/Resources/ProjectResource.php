<?php

namespace App\Http\Resources;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Project */
class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'workspace_id' => (string) $this->workspace_id,
            'default_environment_id' => $this->default_environment_id,
            'name' => $this->name,
            'services_count' => (int) $this->services_count,
            'environments_count' => (int) $this->environments_count,
            'default_environment' => EnvironmentResource::make($this->whenLoaded('defaultEnvironment')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
