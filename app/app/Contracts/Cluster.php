<?php

namespace App\Contracts;

use App\Data\Cluster\Config;
use App\Data\Cluster\MachineConfig;

/**
 * Not bound in the container. Access via $workspace->cluster() instead.
 */
interface Cluster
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
     * Get nodes/machines from cluster.
     *
     * @return MachineConfig[]
     */
    public function nodes(): array;
}
