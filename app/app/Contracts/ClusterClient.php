<?php

namespace App\Contracts;

use App\Data\Cluster\Config;
use App\Data\Cluster\MachineConfig;
use GuzzleHttp\Promise\PromiseInterface;

/**
 * Not bound in the container. Access via $cluster->client() instead.
 */
interface ClusterClient
{
    /**
     * Get current state from cluster as Config.
     */
    public function config(): Config;

    /**
     * Deploy a config to the cluster.
     */
    public function deploy(Config $config): Config;

    /**
     * Get nodes/machines from cluster asynchronously.
     *
     * @return PromiseInterface<MachineConfig[]>
     */
    public function nodes(): PromiseInterface;

    /**
     * Add a node to the cluster via SSH provisioning.
     */
    public function addNode(
        string $host,
        string $sshKey,
        ?string $name = null,
        ?string $user = null,
        ?int $port = null,
        ?string $publicIP = null,
    ): void;
}
