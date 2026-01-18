<?php

namespace App\Models;

use App\Data\Service\ServiceConfigSnapshot;
use App\Enums\DeploymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeploymentConfig extends Model
{
    /** @use HasFactory<\Database\Factories\DeploymentConfigFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'config' => ServiceConfigSnapshot::class,
            'status' => DeploymentStatus::class,
            'committed_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
