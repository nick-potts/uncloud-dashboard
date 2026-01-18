<?php

namespace App\Actions;

use App\Data\Service\ServiceConfigSnapshot;
use App\Enums\DeploymentStatus;
use App\Models\DeploymentConfig;
use App\Models\Service;

class CommitServiceAction
{
    public function __invoke(Service $service, DeploymentStatus $status = DeploymentStatus::Pending): DeploymentConfig
    {
        return DeploymentConfig::query()->create([
            'workspace_id' => $service->workspace_id,
            'service_id' => $service->id,
            'config' => ServiceConfigSnapshot::fromService($service),
            'schema_version' => 1,
            'status' => $status,
            'committed_at' => now(),
        ]);
    }
}
