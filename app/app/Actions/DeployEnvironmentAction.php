<?php

namespace App\Actions;

use App\Data\Cluster\Config;
use App\Data\Cluster\ServiceConfig;
use App\Enums\DeploymentStatus;
use App\Jobs\DeployEnvironmentJob;
use App\Models\Deployment;
use App\Models\Environment;

class DeployEnvironmentAction
{
    /**
     * Commit all services and optionally deploy.
     *
     * Commit: snapshot all services → create Deployment (status=committed)
     * Deploy: take latest committed deployment (or snapshot fresh) → set status=deploying → dispatch job
     */
    public function __invoke(Environment $environment, bool $deploy = true): ?Deployment
    {
        $serviceConfigs = $environment->services()
            ->with(['envVars', 'httpEndpoints', 'imageSource'])
            ->get()
            ->map(fn ($service) => ServiceConfig::fromService($service))
            ->filter(fn (ServiceConfig $c) => $c->image !== null)
            ->values()
            ->all();

        if (empty($serviceConfigs)) {
            return null;
        }

        $deployment = Deployment::query()->create([
            'environment_id' => $environment->id,
            'workspace_id' => $environment->workspace_id,
            'config' => new Config(services: $serviceConfigs),
            'status' => $deploy ? DeploymentStatus::Deploying : DeploymentStatus::Committed,
        ]);

        if ($deploy) {
            DeployEnvironmentJob::dispatch($deployment);
        }

        return $deployment;
    }
}
