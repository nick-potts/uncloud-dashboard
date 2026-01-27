<?php

namespace App\Models;

use App\Concerns\BroadcastsToWorkspace;
use App\Concerns\HasDebouncedBroadcasts;
use App\Enums\ProvisioningStatus;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provisioning extends Model
{
    use BroadcastsEvents, BroadcastsToWorkspace, HasDebouncedBroadcasts, HasFactory, HasUuids {
        BroadcastsToWorkspace::broadcastOn insteadof BroadcastsEvents;
    }

    protected function casts(): array
    {
        return [
            'status' => ProvisioningStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ProvisioningLog::class);
    }
}
