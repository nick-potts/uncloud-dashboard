<?php

namespace App\Data\Pipes;

use Spatie\LaravelData\DataPipes\DataPipe;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataClass;

class MigrateSchemaVersionPipe implements DataPipe
{
    public const CURRENT_VERSION = 1;

    public function handle(mixed $payload, DataClass $class, array $properties, CreationContext $creationContext): array
    {
        $version = $properties['schema_version'] ?? self::CURRENT_VERSION;

        // v1 → v2: example future migration (added memory_limit)
        // if ($version < 2) {
        //     $properties['memory_limit'] = null;
        // }

        return $properties;
    }
}
