<?php

namespace App\Data;

use Spatie\LaravelData\Data;

class BuildResult extends Data
{
    public function __construct(
        public bool $success,
        public ?string $image = null,
        public ?string $error = null,
        public ?string $buildLog = null,
    ) {}

    public static function success(string $image, ?string $buildLog = null): self
    {
        return new self(
            success: true,
            image: $image,
            buildLog: $buildLog,
        );
    }

    public static function failure(string $error, ?string $buildLog = null): self
    {
        return new self(
            success: false,
            error: $error,
            buildLog: $buildLog,
        );
    }
}
