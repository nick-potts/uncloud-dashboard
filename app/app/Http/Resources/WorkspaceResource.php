<?php

namespace App\Http\Resources;

use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Workspace */
class WorkspaceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'name' => $this->name,
            'avatar' => $this->avatar,
            'cluster' => ClusterResource::make($this->whenLoaded('cluster')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
