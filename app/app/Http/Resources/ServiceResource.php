<?php

namespace App\Http\Resources;

use App\Models\Service;
use App\Services\ServiceSchema;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Service */
class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Service $service */
        $service = $this->resource;
        $service->loadMissing(['envVars', 'httpEndpoints', 'imageSource', 'deploymentConfigs']);

        $staged = $service->getStagedConfig();
        $baseline = $service->getBaselineConfig();

        $schema = app(ServiceSchema::class);
        $hydrated = $schema->hydrate($staged, $baseline);

        return [
            'id' => (string) $this->id,
            'project_id' => (string) $this->project_id,
            'environment_id' => (string) $this->environment_id,
            'workspace_id' => (string) $this->workspace_id,
            'name' => $this->name,
            'status' => $this->resource->getStatus()->value,

            /** @var array<string, object> */
            'schema' => array_map(fn ($f) => $f->toArray(), $hydrated),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
