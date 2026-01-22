<?php

namespace App\Sdk\Uncloud\Requests;

use App\Data\Cluster\MachineConfig;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class ListMachines extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/machines';
    }

    /**
     * @return MachineConfig[]
     */
    public function createDtoFromResponse(Response $response): array
    {
        $data = $response->json() ?? [];

        return array_map(fn (array $machine) => MachineConfig::fromApiResponse($machine), $data);
    }
}
