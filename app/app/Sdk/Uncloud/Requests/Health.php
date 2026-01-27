<?php

namespace App\Sdk\Uncloud\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class Health extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/health';
    }

    public function createDtoFromResponse(Response $response): HealthResponse
    {
        $data = $response->json();

        return new HealthResponse(
            status: $data['status'],
            version: $data['version'] ?? null,
            error: $data['error'] ?? null,
        );
    }
}
