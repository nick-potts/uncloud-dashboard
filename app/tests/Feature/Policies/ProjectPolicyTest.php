<?php

use App\Policies\ProjectPolicy;

it('can be instantiated', function () {
    expect(new ProjectPolicy)->toBeInstanceOf(ProjectPolicy::class);
});

it('has viewAny method', function () {
    expect(method_exists(new ProjectPolicy, 'viewAny'))->toBeTrue();
});

it('has view method', function () {
    expect(method_exists(new ProjectPolicy, 'view'))->toBeTrue();
});

it('has create method', function () {
    expect(method_exists(new ProjectPolicy, 'create'))->toBeTrue();
});

it('has update method', function () {
    expect(method_exists(new ProjectPolicy, 'update'))->toBeTrue();
});

it('has delete method', function () {
    expect(method_exists(new ProjectPolicy, 'delete'))->toBeTrue();
});
