<?php

use App\Enums\ProvisioningStatus;
use App\Models\Provisioning;
use App\Models\ProvisioningLog;
use App\Models\Workspace;
use Illuminate\Support\Carbon;

it('casts status to ProvisioningStatus enum', function () {
    $provisioning = Provisioning::factory()->running()->create();

    expect($provisioning->status)->toBe(ProvisioningStatus::Running);
});

it('casts started_at to datetime', function () {
    $provisioning = Provisioning::factory()->running()->create();

    expect($provisioning->started_at)->toBeInstanceOf(Carbon::class);
});

it('casts completed_at to datetime', function () {
    $provisioning = Provisioning::factory()->completed()->create();

    expect($provisioning->completed_at)->toBeInstanceOf(Carbon::class);
});

it('belongs to workspace', function () {
    $workspace = Workspace::factory()->create();
    $provisioning = Provisioning::factory()->create(['workspace_id' => $workspace->id]);

    expect($provisioning->workspace)->toBeInstanceOf(Workspace::class)
        ->and($provisioning->workspace->id)->toBe($workspace->id);
});

it('has many logs', function () {
    $provisioning = Provisioning::factory()->create();

    ProvisioningLog::factory()->count(3)->create([
        'provisioning_id' => $provisioning->id,
    ]);

    expect($provisioning->logs)->toHaveCount(3);
});
