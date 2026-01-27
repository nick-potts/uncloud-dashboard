<?php

use App\Models\SshKey;
use App\Models\Workspace;

it('encrypts private_key', function () {
    $privateKey = "-----BEGIN OPENSSH PRIVATE KEY-----\ntest-key-data\n-----END OPENSSH PRIVATE KEY-----";

    $sshKey = SshKey::factory()->create(['private_key' => $privateKey]);
    $sshKey->refresh();

    expect($sshKey->private_key)->toBe($privateKey);
});

it('hides private_key from serialization', function () {
    $sshKey = SshKey::factory()->create();

    expect($sshKey->toArray())->not->toHaveKey('private_key');
});

it('belongs to workspace', function () {
    $workspace = Workspace::factory()->create();
    $sshKey = SshKey::factory()->create(['workspace_id' => $workspace->id]);

    expect($sshKey->workspace)->toBeInstanceOf(Workspace::class)
        ->and($sshKey->workspace->id)->toBe($workspace->id);
});
