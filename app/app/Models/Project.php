<?php

namespace App\Models;

use App\Http\Resources\ProjectResource;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use BroadcastsEvents, HasFactory;

    public function broadcastOn(string $event): array
    {
        return [new PrivateChannel("workspaces.{$this->workspace_id}")];
    }

    public function broadcastWith(string $event): array
    {
        return ['model' => ProjectResource::make($this)->resolve()];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function environments(): HasMany
    {
        return $this->hasMany(Environment::class);
    }
}
