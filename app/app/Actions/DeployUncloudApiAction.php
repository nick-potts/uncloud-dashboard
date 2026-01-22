<?php

namespace App\Actions;

use App\Data\Cluster\Config;
use App\Data\Cluster\PortConfig;
use App\Data\Cluster\ServiceConfig;
use App\Data\Cluster\VolumeConfig;
use App\Models\Workspace;

class DeployUncloudApiAction
{
    public function __invoke(Workspace $workspace, string $tag = 'latest'): Config
    {
        $cluster = $workspace->cluster();

        if (! $cluster) {
            throw new \RuntimeException('Workspace has no cluster configured');
        }

        // Get current service to preserve hostname
        $currentConfig = $cluster->config();
        $currentService = collect($currentConfig->services)->firstWhere('name', 'uncloud-api');
        $hostname = $currentService?->ports[0]?->hostname;

        if (! $hostname) {
            throw new \RuntimeException('Could not find existing uncloud-api hostname');
        }

        $result = $cluster->deploy(new Config(services: [
            new ServiceConfig(
                name: 'uncloud-api',
                image: "ghcr.io/nick-potts/uncloud-dashboard/uncloud-api:{$tag}",
                env: [
                    'UNCLOUD_API_KEY' => $workspace->api_key,
                ],
                ports: [
                    new PortConfig(
                        container_port: 8080,
                        protocol: 'https',
                        hostname: $hostname,
                    ),
                ],
                volumes: [
                    VolumeConfig::bind(
                        hostPath: '/run/uncloud/uncloud.sock',
                        containerPath: '/run/uncloud/uncloud.sock',
                    ),
                ],
            ),
        ]));

        // Self-deploy may return empty - retry fetching config
        if (empty($result->services)) {
            return retry(3, fn () => $cluster->config(), 2000);
        }

        return $result;
    }
}
