<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('returns authenticated user data', function () {
    $response = $this->getJson('/api/v1/users/me');

    $response->assertOk()
        ->assertJsonPath('id', (string) $this->user->id)
        ->assertJsonPath('email', $this->user->email);
});
