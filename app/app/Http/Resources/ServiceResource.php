<?php

namespace App\Http\Resources;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Service */
class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Service $service */
        $service = $this->resource;
        $service->loadMissing(['envVars', 'httpEndpoints', 'imageSource', 'environment.latestDeployment']);

        return [
            'id' => (string) $this->id,
            'project_id' => (string) $this->project_id,
            'environment_id' => (string) $this->environment_id,
            'workspace_id' => (string) $this->workspace_id,
            'name' => $this->name,
            'status' => $this->resource->getStatus()->value,

            'config' => ServiceConfigResource::make($service->getStagedConfig()),
            /** @var ServiceConfigResource|null */
            'committed_config' => ServiceConfigResource::make($this->when($service->hasAppended('committed_config'), fn () => $service->committed_config)),
            /** @var ServiceConfigResource|null */
            'running_config' => ServiceConfigResource::make($this->when($service->hasAppended('running_config'), fn () => $service->running_config)),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
