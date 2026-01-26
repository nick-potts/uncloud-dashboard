<?php

namespace App\Actions;

use App\Data\Cluster\Config;
use App\Data\Cluster\PortConfig;
use App\Data\Cluster\ServiceConfig;
use App\Data\Cluster\VolumeConfig;
use App\Models\Workspace;
use Saloon\Exceptions\Request\Statuses\GatewayTimeoutException;

class DeployUncloudApiAction
{
    public function __invoke(Workspace $workspace, string $tag = 'latest'): Config
    {
        $client = $workspace->cluster?->client();

        if (! $client) {
            throw new \RuntimeException('Workspace has no cluster configured');
        }

        // Get current service to preserve hostname
        $currentConfig = $client->config();
        $currentService = collect($currentConfig->services)->firstWhere('name', 'uncloud-api');
        $hostname = $currentService?->ports[0]?->hostname;

        if (! $hostname) {
            throw new \RuntimeException('Could not find existing uncloud-api hostname');
        }

        try {
            return $client->deploy(new Config(services: [
                new ServiceConfig(
                    name: 'uncloud-api',
                    image: "ghcr.io/nick-potts/uncloud-dashboard/uncloud-api:{$tag}",
                    env: [
                        'UNCLOUD_API_KEY' => $workspace->cluster->api_key,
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
        } catch (GatewayTimeoutException) {
            return $client->config();
        }
    }
}
