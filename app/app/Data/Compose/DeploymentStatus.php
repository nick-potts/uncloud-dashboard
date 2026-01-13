<?php

namespace App\Data\Compose;

use App\Enums\DeploymentState;

class DeploymentStatus
{
    public function __construct(
        public DeploymentState $state,
        public ?string $message = null,
    ) {}
}
