<?php

namespace App\Data\Service;

use Spatie\LaravelData\Data;

class ConfigChange extends Data
{
    public function __construct(
        public string $field,
        public string $label,
        public string $category,
        public string $type,
        public mixed $from,
        public mixed $to,
    ) {}
}
