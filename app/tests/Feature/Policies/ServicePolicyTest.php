<?php

use App\Policies\ServicePolicy;

it('can be instantiated', function () {
    expect(new ServicePolicy)->toBeInstanceOf(ServicePolicy::class);
});

it('has viewAny method', function () {
    expect(method_exists(new ServicePolicy, 'viewAny'))->toBeTrue();
});

it('has view method', function () {
    expect(method_exists(new ServicePolicy, 'view'))->toBeTrue();
});

it('has create method', function () {
    expect(method_exists(new ServicePolicy, 'create'))->toBeTrue();
});

it('has update method', function () {
    expect(method_exists(new ServicePolicy, 'update'))->toBeTrue();
});

it('has delete method', function () {
    expect(method_exists(new ServicePolicy, 'delete'))->toBeTrue();
});
