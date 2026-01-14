<?php

namespace App\Sdk\Uncloud;

use App\Data\Cluster\Config;
use App\Data\Cluster\ServiceConfig;
use App\Sdk\Uncloud\Requests\Deploy;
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
}
