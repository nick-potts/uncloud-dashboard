<?php

namespace App\Data\Cluster;

use Spatie\LaravelData\Data;

class ServiceResult extends Data
{
    public function __construct(
        public string $name,
        public string $status,
        public ?string $id = null,
        public ?string $error = null,
    ) {}

    public function isSuccessful(): bool
    {
        return $this->status !== 'failed';
    }
}
