<?php

namespace App\Sdk\Uncloud\Requests;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class ProvisionMachine extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        protected string $host,
        protected ?string $name = null,
        protected ?string $user = null,
        protected ?int $port = null,
        protected ?string $sshKey = null,
        protected ?string $keyPath = null,
        protected ?string $publicIP = null,
    ) {}

    protected function defaultConfig(): array
    {
        return [
            'timeout' => 600,
        ];
    }

    public function resolveEndpoint(): string
    {
        return '/machines/provision';
    }

    protected function defaultBody(): array
    {
        $body = ['host' => $this->host];

        if ($this->name !== null) {
            $body['name'] = $this->name;
        }

        if ($this->user !== null) {
            $body['user'] = $this->user;
        }

        if ($this->port !== null) {
            $body['port'] = $this->port;
        }

        if ($this->sshKey !== null) {
            $body['sshKey'] = $this->sshKey;
        }

        if ($this->keyPath !== null) {
            $body['keyPath'] = $this->keyPath;
        }

        if ($this->publicIP !== null) {
            $body['publicIP'] = $this->publicIP;
        }

        return $body;
    }
}
