<?php

namespace App\Concerns;

use App\Jobs\BroadcastModelUpdate;
use Mpbarlow\LaravelQueueDebouncer\Facade\Debouncer;

trait HasDebouncedBroadcasts
{
    public function broadcastUpdatedDebounced(?int $seconds = 1): void
    {
        Debouncer::debounce(
            new BroadcastModelUpdate(static::class, $this->getKey()),
            $seconds ?? $this->broadcastDebounceSeconds ?? 1,
            static::class.$this->getKey()
        );
    }
}
