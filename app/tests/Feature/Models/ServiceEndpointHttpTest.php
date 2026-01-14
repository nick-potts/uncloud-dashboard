<?php

use App\Models\Service;
use App\Models\ServiceEndpointHttp;

it('creates endpoint with container port and hostname', function () {
    $endpoint = ServiceEndpointHttp::factory()->create([
        'container_port' => 8080,
        'hostname' => 'api.example.com',
    ]);

    expect($endpoint->container_port)->toBe(8080)
        ->and($endpoint->hostname)->toBe('api.example.com');
});

it('creates endpoint with auto hostname when null', function () {
    $endpoint = ServiceEndpointHttp::factory()->create([
        'container_port' => 3000,
        'hostname' => null,
    ]);

    expect($endpoint->container_port)->toBe(3000)
        ->and($endpoint->hostname)->toBeNull();
});

it('belongs to service', function () {
    $service = Service::factory()->create();
    $endpoint = ServiceEndpointHttp::factory()->create([
        'service_id' => $service->id,
    ]);

    expect($endpoint->service->id)->toBe($service->id);
});

it('stores resolved hostname', function () {
    $endpoint = ServiceEndpointHttp::factory()->create([
        'hostname' => null,
        'resolved_hostname' => 'auto-generated.uncloud.io',
    ]);

    expect($endpoint->resolved_hostname)->toBe('auto-generated.uncloud.io');
});
