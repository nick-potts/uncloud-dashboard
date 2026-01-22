<?php

namespace App\Sdk\Uncloud;

use App\Data\Cluster\Config;
use App\Data\Cluster\MachineConfig;
use App\Data\Cluster\ServiceConfig;
use App\Sdk\Uncloud\Requests\Deploy;
use App\Sdk\Uncloud\Requests\Health;
use App\Sdk\Uncloud\Requests\HealthResponse;
use App\Sdk\Uncloud\Requests\ListMachines;
use App\Sdk\Uncloud\Requests\ListServices;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;

class Uncloud extends Connector
{
    public function __construct(
        protected string $baseUrl,
        protected string $token,
    ) {}

    public function resolveBaseUrl(): string
    {
        return $this->baseUrl;
    }

    protected function defaultAuth(): TokenAuthenticator
    {
        return new TokenAuthenticator($this->token);
    }

    /**
     * @param  ServiceConfig[]  $services
     */
    public function deploy(array $services): Config
    {
        return $this->send(new Deploy($services))->dto();
    }

    public function services(): Config
    {
        return $this->send(new ListServices)->dto();
    }

    /**
     * @return MachineConfig[]
     */
    public function machines(): array
    {
        return $this->send(new ListMachines)->dto();
    }

    public function health(): HealthResponse
    {
        return $this->send(new Health)->dto();
    }
}
