<?php

use App\Sdk\Uncloud\Requests\ListServices;
use Saloon\Enums\Method;

it('resolves to /services endpoint', function () {
    $request = new ListServices;
    expect($request->resolveEndpoint())->toBe('/services');
});

it('uses GET method', function () {
    $request = new ListServices;
    expect($request->getMethod())->toBe(Method::GET);
});
