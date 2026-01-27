<?php

use App\Rules\NotExists;

it('converts to correct unique validation string', function () {
    expect((string) new NotExists('provisionings', 'id'))->toBe('unique:provisionings,id');
});

it('basic string representation with table and column', function () {
    expect((string) new NotExists('users', 'email'))->toBe('unique:users,email');
});
