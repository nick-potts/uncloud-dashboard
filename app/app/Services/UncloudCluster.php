<?php

namespace App\Services;

use App\Contracts\Cluster;
use App\Data\Cluster\Config;
use App\Sdk\Uncloud\Uncloud;

class UncloudCluster implements Cluster
{
    private Uncloud $sdk;

    public function __construct(
        string $baseUrl,
        string $apiKey,
    ) {
        $this->sdk = new Uncloud($baseUrl, $apiKey);
    }

    public function config(): Config
    {
        return $this->sdk->services();
    }

    public function deploy(Config $config): Config
    {
        return $this->sdk->deploy($config->services);
    }

    public function nodes(): array
    {
        return $this->sdk->machines();
    }
}
