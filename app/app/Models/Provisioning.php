<?php

namespace App\Models;

use App\Concerns\HasDebouncedBroadcasts;
use App\Enums\ProvisioningStatus;
use App\Http\Resources\ProvisioningResource;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provisioning extends Model
{
    use BroadcastsEvents, HasDebouncedBroadcasts, HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'status' => ProvisioningStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function broadcastOn(string $event): array
    {
        return [new PrivateChannel("workspaces.{$this->workspace_id}")];
    }

    public function broadcastWith(string $event): array
    {
        return ['model' => ProvisioningResource::make($this)->resolve()];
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
