<?php

namespace App\Contracts;

use App\Data\Compose\DeploymentConfig;
use App\Data\Compose\DeploymentStatus;

interface DeploymentOrchestrator
{
    public function create(DeploymentConfig $config): string;

    public function status(string $deploymentId): DeploymentStatus;
}
