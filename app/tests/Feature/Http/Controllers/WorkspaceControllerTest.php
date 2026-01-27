<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('lists user workspaces', function () {
    $response = $this->getJson('/api/v1/workspaces');

    $response->assertOk()
        ->assertJsonCount(1);
});
