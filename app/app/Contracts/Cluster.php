<?php

namespace App\Contracts;

use App\Data\Cluster\Config;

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
}
