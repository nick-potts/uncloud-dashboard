<?php

use App\Enums\NodeDimensions;

it('ServiceWidth equals 250', function () {
    expect(NodeDimensions::ServiceWidth->value)->toBe(250);
});

it('ServiceHeight equals 140', function () {
    expect(NodeDimensions::ServiceHeight->value)->toBe(140);
});
