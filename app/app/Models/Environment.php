<?php

namespace App\Models;

use App\Http\Resources\EnvironmentResource;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Environment extends Model
{
    use BroadcastsEvents, HasFactory, HasUuids;

    public function broadcastOn(string $event): array
    {
        return [new PrivateChannel("workspaces.{$this->project->workspace_id}")];
    }

    public function broadcastWith(string $event): array
    {
        return ['model' => EnvironmentResource::make($this)->resolve()];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }
}
