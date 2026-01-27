<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class BroadcastModelUpdate implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $modelClass,
        public mixed $modelId,
    ) {}

    public function handle(): void
    {
        $model = $this->modelClass::find($this->modelId);

        $model?->broadcastUpdated();
    }
}
