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
use App\Sdk\Uncloud\Requests\ProvisionMachine;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\Response;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;
use Throwable;

class Uncloud extends Connector
{
    use AlwaysThrowOnErrors;

    public function __construct(
        protected string $baseUrl,
        protected string $token,
    ) {}

    public function getRequestException(Response $response, ?Throwable $senderException): ?Throwable
    {
        $json = $response->json();
        $message = $json['errors'][0]['message'] ?? $json['detail'] ?? $json['title'] ?? null;

        if (! $message) {
            return null;
        }

        $status = $response->status();

        return match (true) {
            $status === 500 => new \Saloon\Exceptions\Request\Statuses\InternalServerErrorException($response, $message, 0, $senderException),
            $status === 503 => new \Saloon\Exceptions\Request\Statuses\ServiceUnavailableException($response, $message, 0, $senderException),
            $status === 504 => new \Saloon\Exceptions\Request\Statuses\GatewayTimeoutException($response, $message, 0, $senderException),
            $status >= 500 => new \Saloon\Exceptions\Request\ServerException($response, $message, 0, $senderException),
            $status === 401 => new \Saloon\Exceptions\Request\Statuses\UnauthorizedException($response, $message, 0, $senderException),
            $status === 403 => new \Saloon\Exceptions\Request\Statuses\ForbiddenException($response, $message, 0, $senderException),
            $status === 404 => new \Saloon\Exceptions\Request\Statuses\NotFoundException($response, $message, 0, $senderException),
            $status === 422 => new \Saloon\Exceptions\Request\Statuses\UnprocessableEntityException($response, $message, 0, $senderException),
            $status >= 400 => new \Saloon\Exceptions\Request\ClientException($response, $message, 0, $senderException),
            default => null,
        };
    }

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
     * @return \GuzzleHttp\Promise\PromiseInterface<MachineConfig[]>
     */
    public function machines(): \GuzzleHttp\Promise\PromiseInterface
    {
        return $this->sendAsync(new ListMachines)->then(
            fn (Response $response) => $response->dto()
        );
    }

    public function health(): HealthResponse
    {
        return $this->send(new Health)->dto();
    }

    public function provisionMachine(
        string $host,
        ?string $name = null,
        ?string $user = null,
        ?int $port = null,
        ?string $sshKey = null,
        ?string $keyPath = null,
        ?string $publicIP = null,
    ): void {
        $this->send(new ProvisionMachine(
            host: $host,
            name: $name,
            user: $user,
            port: $port,
            sshKey: $sshKey,
            keyPath: $keyPath,
            publicIP: $publicIP,
        ));
    }
}
