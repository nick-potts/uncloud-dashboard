<?php

use App\Sdk\Uncloud\Requests\Health;
use App\Sdk\Uncloud\Requests\HealthResponse;
use App\Sdk\Uncloud\Uncloud;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('resolves base url', function () {
    $connector = new Uncloud('https://api.example.com', 'test-token');
    expect($connector->resolveBaseUrl())->toBe('https://api.example.com');
});

it('sends health check and returns HealthResponse dto', function () {
    $mockClient = new MockClient([
        Health::class => MockResponse::make([
            'status' => 'healthy',
            'version' => '1.0.0',
        ]),
    ]);

    $connector = new Uncloud('https://api.example.com', 'test-token');
    $connector->withMockClient($mockClient);

    $response = $connector->health();

    expect($response)->toBeInstanceOf(HealthResponse::class)
        ->and($response->status)->toBe('healthy')
        ->and($response->version)->toBe('1.0.0')
        ->and($response->isHealthy())->toBeTrue();
});

it('throws on server error with message', function () {
    $mockClient = new MockClient([
        Health::class => MockResponse::make([
            'errors' => [['message' => 'Internal failure']],
        ], 500),
    ]);

    $connector = new Uncloud('https://api.example.com', 'test-token');
    $connector->withMockClient($mockClient);

    $connector->health();
})->throws(\Saloon\Exceptions\Request\Statuses\InternalServerErrorException::class, 'Internal failure');
