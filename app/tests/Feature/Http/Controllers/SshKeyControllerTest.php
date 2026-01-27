<?php

use App\Models\SshKey;
use App\Models\User;
use App\Models\Workspace;

beforeEach(function () {
    User::factory()->create();
});

it('lists ssh keys for workspace', function () {
    $workspace = Workspace::factory()->create();
    SshKey::factory()->count(3)->sequence(
        ['name' => 'key-one'],
        ['name' => 'key-two'],
        ['name' => 'key-three'],
    )->create(['workspace_id' => $workspace->id]);

    $response = $this->getJson("/api/v1/workspaces/{$workspace->id}/ssh-keys");

    $response->assertOk()
        ->assertJsonCount(3);
});

it('creates ssh key with valid data', function () {
    $workspace = Workspace::factory()->create();

    $response = $this->postJson("/api/v1/workspaces/{$workspace->id}/ssh-keys", [
        'name' => 'deploy-key',
        'private_key' => "-----BEGIN OPENSSH PRIVATE KEY-----\n".str_repeat('a', 100)."\n-----END OPENSSH PRIVATE KEY-----",
        'public_key' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIFakePublicKeyDataForTestingPurposesOnly test@example.com',
    ]);

    $response->assertSuccessful();
    expect(SshKey::where('name', 'deploy-key')->exists())->toBeTrue();
});

it('shows ssh key', function () {
    $sshKey = SshKey::factory()->create();

    $response = $this->getJson("/api/v1/ssh-keys/{$sshKey->id}");

    $response->assertOk()
        ->assertJsonPath('id', $sshKey->id);
});

it('deletes ssh key', function () {
    $sshKey = SshKey::factory()->create();

    $response = $this->deleteJson("/api/v1/ssh-keys/{$sshKey->id}");

    $response->assertNoContent();
    expect(SshKey::find($sshKey->id))->toBeNull();
});

it('validates required fields on create', function () {
    $workspace = Workspace::factory()->create();

    $response = $this->postJson("/api/v1/workspaces/{$workspace->id}/ssh-keys", []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'private_key', 'public_key']);
});
