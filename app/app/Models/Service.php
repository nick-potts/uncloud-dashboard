<?php

namespace App\Models;

use App\Contracts\ProvidesImage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Service extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'labels' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function imageSource(): MorphTo
    {
        return $this->morphTo();
    }

    public function httpEndpoints(): HasMany
    {
        return $this->hasMany(ServiceEndpointHttp::class);
    }

    public function envVars(): MorphMany
    {
        return $this->morphMany(EnvVar::class, 'env_varable');
    }

    public function getDeployableImage(): ?string
    {
        $source = $this->imageSource;

        if ($source instanceof ProvidesImage) {
            return $source->getDeployableImage();
        }

        return null;
    }
}
