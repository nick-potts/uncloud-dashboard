<?php

use App\Sdk\Uncloud\Requests\Health;
use App\Sdk\Uncloud\Requests\HealthResponse;
use Saloon\Enums\Method;

it('resolves to /health endpoint', function () {
    $request = new Health;
    expect($request->resolveEndpoint())->toBe('/health');
});

it('uses GET method', function () {
    $request = new Health;
    expect($request->getMethod())->toBe(Method::GET);
});

it('HealthResponse isHealthy returns true for healthy status', function () {
    $response = new HealthResponse(status: 'healthy', version: '1.0', error: null);
    expect($response->isHealthy())->toBeTrue();
});

it('HealthResponse isHealthy returns false for unhealthy status', function () {
    $response = new HealthResponse(status: 'unhealthy', version: '1.0', error: 'disk full');
    expect($response->isHealthy())->toBeFalse();
});

it('HealthResponse handles null version and error', function () {
    $response = new HealthResponse(status: 'healthy', version: null, error: null);
    expect($response->version)->toBeNull()
        ->and($response->error)->toBeNull()
        ->and($response->isHealthy())->toBeTrue();
});
