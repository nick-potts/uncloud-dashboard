<?php

namespace App\Models;

use App\Contracts\Cluster;
use App\Services\UncloudCluster;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    use HasFactory;

    protected $hidden = ['api_key'];

    public function cluster(): ?Cluster
    {
        if (! $this->api_url) {
            return null;
        }

        return new UncloudCluster(
            baseUrl: $this->api_url,
            apiKey: $this->api_key,
        );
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

    public function servers(): HasMany
    {
        return $this->hasMany(Server::class);
    }

    public function sshKeys(): HasMany
    {
        return $this->hasMany(SshKey::class);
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
