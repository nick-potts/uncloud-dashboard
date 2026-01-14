<?php

namespace App\Sdk\Uncloud\Requests;

use App\Data\Cluster\Config;
use App\Data\Cluster\ServiceConfig;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class Deploy extends Request implements HasBody
{
    use HasJsonBody;
    use TransformsServiceResponse;

    protected Method $method = Method::POST;

    /**
     * @param  ServiceConfig[]  $services
     */
    public function __construct(
        protected array $services,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/deploy';
    }

    protected function defaultBody(): array
    {
        return [
            'services' => array_map(fn (ServiceConfig $s) => $this->transformService($s), $this->services),
        ];
    }

    private function transformService(ServiceConfig $service): array
    {
        $data = $service->toArray();

        if (empty($data['env'])) {
            $data['env'] = (object) [];
        }
        if (empty($data['labels'])) {
            $data['labels'] = (object) [];
        }

        return $data;
    }

    public function createDtoFromResponse(Response $response): Config
    {
        return Config::from($this->transformResponse($response->json()));
    }
}
