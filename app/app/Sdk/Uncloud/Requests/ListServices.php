<?php

namespace App\Sdk\Uncloud\Requests;

use App\Data\Cluster\Config;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class ListServices extends Request
{
    use TransformsServiceResponse;

    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/services';
    }

    public function createDtoFromResponse(Response $response): Config
    {
        return Config::from($this->transformResponse($response->json()));
    }
}
