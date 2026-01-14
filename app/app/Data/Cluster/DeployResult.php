<?php

namespace App\Data\Cluster;

use Spatie\LaravelData\Data;

class DeployResult extends Data
{
    /**
     * @param  ServiceResult[]  $services
     */
    public function __construct(
        public array $services,
    ) {}

    public function successful(): bool
    {
        foreach ($this->services as $service) {
            if (! $service->isSuccessful()) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return ServiceResult[]
     */
    public function failed(): array
    {
        return array_filter($this->services, fn (ServiceResult $svc) => ! $svc->isSuccessful());
    }
}
