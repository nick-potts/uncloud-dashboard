<?php

use App\Data\Cluster\PortConfig;
use App\Data\Cluster\ServiceConfig;
use App\Sdk\Uncloud\Requests\Deploy;
use App\Sdk\Uncloud\Uncloud;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

test('deploy sends services to the api', function () {
    $mockClient = new MockClient([
        Deploy::class => MockResponse::make([
            'services' => [
                ['name' => 'web', 'status' => 'created', 'id' => 'svc-123'],
            ],
        ]),
    ]);

    $sdk = new Uncloud('http://localhost:8080', 'test-token');
    $sdk->withMockClient($mockClient);

    $response = $sdk->deploy([
        new ServiceConfig(
            name: 'web',
            image: 'nginx:latest',
            replicas: 2,
            ports: [
                new PortConfig(
                    container_port: 80,
                    protocol: 'http',
                    hostname: 'example.com',
                ),
            ],
        ),
    ]);

    expect($response->services)->toHaveCount(1);
    expect($response->services[0]->name)->toBe('web');

    $mockClient->assertSent(Deploy::class);
});

test('deploy request body is correctly formatted', function () {
    $mockClient = new MockClient([
        Deploy::class => MockResponse::make(['services' => []]),
    ]);

    $sdk = new Uncloud('http://localhost:8080', 'test-token');
    $sdk->withMockClient($mockClient);

    $name = 'api';
    $image = 'myapp:v1';
    $replicas = 3;
    $env = ['APP_ENV' => 'production'];
    $containerPort = 8080;

    $sdk->deploy([
        new ServiceConfig(
            name: $name,
            image: $image,
            replicas: $replicas,
            env: $env,
            labels: ['team' => 'backend'],
            ports: [
                new PortConfig(container_port: $containerPort, protocol: 'https', hostname: 'api.example.com'),
            ],
        ),
    ]);

    $mockClient->assertSent(function (Deploy $request) use ($name, $image, $replicas, $env, $containerPort) {
        $body = $request->body()->all();

        expect($body['services'])->toHaveCount(1);
        expect($body['services'][0]['name'])->toBe($name);
        expect($body['services'][0]['image'])->toBe($image);
        expect($body['services'][0]['replicas'])->toBe($replicas);
        expect($body['services'][0]['env'])->toBe($env);
        expect($body['services'][0]['ports'][0]['container_port'])->toBe($containerPort);

        return true;
    });
});
