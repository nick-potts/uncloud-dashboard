<?php

use App\Models\Provisioning;
use App\Models\ProvisioningLog;
use Illuminate\Support\Carbon;

it('belongs to provisioning', function () {
    $provisioning = Provisioning::factory()->create();
    $log = ProvisioningLog::factory()->create(['provisioning_id' => $provisioning->id]);

    expect($log->provisioning)->toBeInstanceOf(Provisioning::class)
        ->and($log->provisioning->id)->toBe($provisioning->id);
});

it('casts is_output to boolean', function () {
    $log = ProvisioningLog::factory()->output()->create();

    expect($log->is_output)->toBeTrue()
        ->and($log->is_output)->toBeBool();
});

it('casts created_at to datetime', function () {
    $log = ProvisioningLog::factory()->create();

    expect($log->created_at)->toBeInstanceOf(Carbon::class);
});
