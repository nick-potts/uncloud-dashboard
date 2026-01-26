<?php

namespace App\Models;

use App\Http\Resources\ProjectResource;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use BroadcastsEvents, HasFactory, HasUuids;

    public function broadcastOn(string $event): array
    {
        return [new PrivateChannel("workspaces.{$this->workspace_id}")];
    }

    public function broadcastWith(string $event): array
    {
        $this->loadCount(['services', 'environments']);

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

    public function defaultEnvironment(): BelongsTo
    {
        return $this->belongsTo(Environment::class, 'default_environment_id')
            ->withDefault(function (Environment $env, Project $project) {
                $env->name = 'Production';
                $env->workspace_id = $project->workspace_id;
                $env->project_id = $project->id;
            });
    }
}
