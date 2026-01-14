<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;

uses()->group('e2e');

it('can reach the API health endpoint', function () {
    $response = Http::get($this->manager()->getApiBaseUrl().'/health');

    expect($response->successful())->toBeTrue()
        ->and($response->json('status'))->toBe('healthy');
});

it('can list machines in the cluster', function () {
    $response = Http::withToken($this->manager()->getApiKey())
        ->get($this->manager()->getApiBaseUrl().'/machines');

    expect($response->successful())->toBeTrue();

    $machines = $response->json();
    expect($machines)->toBeArray()
        ->and(count($machines))->toBeGreaterThanOrEqual(1);
});

it('can list services (initially empty)', function () {
    $response = Http::withToken($this->manager()->getApiKey())
        ->get($this->manager()->getApiBaseUrl().'/services');

    expect($response->successful())->toBeTrue();

    $services = $response->json();
    expect($services)->toBeArray();
});
