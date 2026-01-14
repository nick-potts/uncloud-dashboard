<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use RuntimeException;

class EnvVar extends Model
{
    /** @use HasFactory<\Database\Factories\EnvVarFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sealed' => 'boolean',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function envVarable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getEnvVarable(): Service|GitSource
    {
        $envVarable = $this->envVarable;

        if (! is_object($envVarable)) {
            throw new RuntimeException('EnvVar has no associated model');
        }

        return match ($envVarable::class) {
            Service::class,
            GitSource::class => $envVarable,
            default => throw new RuntimeException('Unexpected relation: '.$envVarable::class),
        };
    }
}
