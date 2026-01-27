<?php

use App\Policies\WorkspacePolicy;

it('can be instantiated', function () {
    expect(new WorkspacePolicy)->toBeInstanceOf(WorkspacePolicy::class);
});

it('has viewAny method', function () {
    expect(method_exists(new WorkspacePolicy, 'viewAny'))->toBeTrue();
});

it('has view method', function () {
    expect(method_exists(new WorkspacePolicy, 'view'))->toBeTrue();
});

it('has create method', function () {
    expect(method_exists(new WorkspacePolicy, 'create'))->toBeTrue();
});

it('has update method', function () {
    expect(method_exists(new WorkspacePolicy, 'update'))->toBeTrue();
});

it('has delete method', function () {
    expect(method_exists(new WorkspacePolicy, 'delete'))->toBeTrue();
});
