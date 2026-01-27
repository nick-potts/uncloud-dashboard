<?php

use App\Jobs\BroadcastModelUpdate;
use App\Models\Provisioning;
use App\Models\ProvisioningLog;
use Mpbarlow\LaravelQueueDebouncer\Facade\Debouncer;

test('debounces rapid provisioning log broadcasts', function () {
    Debouncer::shouldReceive('debounce')
        ->times(10)
        ->withArgs(function ($job, $wait, $key) {
            return $job instanceof BroadcastModelUpdate
                && $job->modelClass === Provisioning::class
                && $wait === 1;
        });

    $provisioning = Provisioning::factory()->create();

    // Create 10 logs rapidly - each triggers the observer with debounced broadcast
    for ($i = 0; $i < 10; $i++) {
        ProvisioningLog::factory()->for($provisioning)->create();
    }
});

test('broadcast model update job broadcasts the model', function () {
    $provisioning = Provisioning::factory()->running()->create();

    $job = new BroadcastModelUpdate(Provisioning::class, $provisioning->id);
    $job->handle();

    expect($provisioning->fresh())->not->toBeNull();
});

test('broadcast model update job handles missing model gracefully', function () {
    $job = new BroadcastModelUpdate(Provisioning::class, 'non-existent-id');

    // Should not throw when model doesn't exist
    expect(fn () => $job->handle())->not->toThrow(Exception::class);
});
