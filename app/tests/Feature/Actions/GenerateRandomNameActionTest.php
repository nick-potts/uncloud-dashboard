<?php

use App\Actions\GenerateRandomNameAction;

it('returns adjective-noun format string', function () {
    $name = app(GenerateRandomNameAction::class)();

    expect($name)->toMatch('/^[a-z]+-[a-z]+$/');
});

it('returns non-empty string', function () {
    $name = app(GenerateRandomNameAction::class)();

    expect($name)->toBeString()->not->toBeEmpty();
});
