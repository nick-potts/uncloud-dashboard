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
        return array_filter([
            'host' => $this->host,
            'name' => $this->name,
            'user' => $this->user,
            'port' => $this->port,
            'sshKey' => $this->sshKey,
            'keyPath' => $this->keyPath,
            'publicIP' => $this->publicIP,
        ], fn ($v) => $v !== null);
    }
}
