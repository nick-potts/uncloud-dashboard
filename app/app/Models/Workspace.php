<?php

namespace App\Models;

use App\Http\Resources\WorkspaceResource;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Workspace extends Model
{
    use BroadcastsEvents, HasFactory, HasUuids;

    public function broadcastOn(string $event): array
    {
        return [new PrivateChannel("workspaces.{$this->id}")];
    }

    public function broadcastWith(string $event): array
    {
        return ['model' => WorkspaceResource::make($this)->resolve()];
    }

    public function cluster(): HasOne
    {
        return $this->hasOne(Cluster::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_workspace', 'workspace_id', 'user_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function sshKeys(): HasMany
    {
        return $this->hasMany(SshKey::class);
    }

    public function provisionings(): HasMany
    {
        return $this->hasMany(Provisioning::class);
    }

    public function gitProviders(): HasMany
    {
        return $this->hasMany(GitProvider::class);
    }

    public function gitSources(): HasMany
    {
        return $this->hasMany(GitSource::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }
}
