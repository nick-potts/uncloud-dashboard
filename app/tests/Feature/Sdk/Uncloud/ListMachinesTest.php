<?php

use App\Sdk\Uncloud\Requests\ListMachines;
use Saloon\Enums\Method;

it('resolves to /machines endpoint', function () {
    $request = new ListMachines;
    expect($request->resolveEndpoint())->toBe('/machines');
});

it('uses GET method', function () {
    $request = new ListMachines;
    expect($request->getMethod())->toBe(Method::GET);
});
