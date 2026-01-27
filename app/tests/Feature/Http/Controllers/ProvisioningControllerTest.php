<?php

use App\Models\Provisioning;
use App\Models\SshKey;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    User::factory()->create();
    Queue::fake();
});

it('lists provisionings latest first', function () {
    $workspace = Workspace::factory()->create();
    $first = Provisioning::factory()->create([
        'workspace_id' => $workspace->id,
        'created_at' => now()->subDay(),
    ]);
    $second = Provisioning::factory()->create([
        'workspace_id' => $workspace->id,
        'created_at' => now(),
    ]);

    $response = $this->getJson("/api/v1/workspaces/{$workspace->id}/provisionings");

    $response->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $second->id)
        ->assertJsonPath('1.id', $first->id);
});

it('creates provisioning with valid data', function () {
    $workspace = Workspace::factory()->create();
    $sshKey = SshKey::factory()->create(['workspace_id' => $workspace->id]);
    $provisioningId = fake()->uuid();

    $response = $this->postJson("/api/v1/workspaces/{$workspace->id}/provisionings", [
        'id' => $provisioningId,
        'host' => '192.168.1.100',
        'ssh_key_id' => $sshKey->id,
        'ssh_user' => 'ubuntu',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('id', $provisioningId);

    expect(Provisioning::find($provisioningId))->not->toBeNull();
});

it('validates required fields', function () {
    $workspace = Workspace::factory()->create();

    $response = $this->postJson("/api/v1/workspaces/{$workspace->id}/provisionings", []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['id', 'host', 'ssh_key_id']);
});

it('validates id must be uuid', function () {
    $workspace = Workspace::factory()->create();
    $sshKey = SshKey::factory()->create(['workspace_id' => $workspace->id]);

    $response = $this->postJson("/api/v1/workspaces/{$workspace->id}/provisionings", [
        'id' => 'not-a-uuid',
        'host' => '192.168.1.100',
        'ssh_key_id' => $sshKey->id,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['id']);
});

it('shows a single provisioning', function () {
    $provisioning = Provisioning::factory()->create();

    $response = $this->getJson("/api/v1/provisionings/{$provisioning->id}");

    $response->assertOk()
        ->assertJsonPath('id', $provisioning->id);
});
