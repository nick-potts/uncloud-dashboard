<?php

namespace App\Sdk\Uncloud\Requests;

class HealthResponse
{
    public function __construct(
        public string $status,
        public ?string $version,
        public ?string $error,
    ) {}

    public function isHealthy(): bool
    {
        return $this->status === 'healthy';
    }
}
