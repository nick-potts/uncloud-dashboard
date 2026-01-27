<?php

use App\Policies\EnvironmentPolicy;

it('can be instantiated', function () {
    expect(new EnvironmentPolicy)->toBeInstanceOf(EnvironmentPolicy::class);
});

it('has viewAny method', function () {
    expect(method_exists(new EnvironmentPolicy, 'viewAny'))->toBeTrue();
});

it('has view method', function () {
    expect(method_exists(new EnvironmentPolicy, 'view'))->toBeTrue();
});

it('has create method', function () {
    expect(method_exists(new EnvironmentPolicy, 'create'))->toBeTrue();
});

it('has update method', function () {
    expect(method_exists(new EnvironmentPolicy, 'update'))->toBeTrue();
});

it('has delete method', function () {
    expect(method_exists(new EnvironmentPolicy, 'delete'))->toBeTrue();
});
