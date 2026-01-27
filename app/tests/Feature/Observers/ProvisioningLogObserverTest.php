<?php

use App\Jobs\BroadcastModelUpdate;
use App\Models\Provisioning;
use App\Models\ProvisioningLog;
use Mpbarlow\LaravelQueueDebouncer\Facade\Debouncer;

it('triggers debounced broadcast when log is created', function () {
    Debouncer::shouldReceive('debounce')
        ->once()
        ->withArgs(function ($job, $wait, $key) {
            return $job instanceof BroadcastModelUpdate
                && $job->modelClass === Provisioning::class
                && $wait === 1;
        });

    $provisioning = Provisioning::factory()->create();
    ProvisioningLog::factory()->for($provisioning)->create();
});
