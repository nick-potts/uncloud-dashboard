<?php

namespace App\Models;

use App\Contracts\ProvidesImage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class GitSource extends Model implements ProvidesImage
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'wait_for_ci' => 'boolean',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function gitProvider(): BelongsTo
    {
        return $this->belongsTo(GitProvider::class);
    }

    public function envVars(): MorphMany
    {
        return $this->morphMany(EnvVar::class, 'env_varable');
    }

    public function getDeployableImage(): string
    {
        // Build logic will be implemented later
        // For now, return a placeholder indicating build is needed
        throw new \RuntimeException('GitSource requires building before deployment');
    }
}
