<?php

namespace App\Models;

use App\Contracts\ClusterClient;
use App\Data\Cluster\Config;
use App\Observers\ClusterObserver;
use App\Services\UncloudCluster;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(ClusterObserver::class)]
class Cluster extends Model
{
    use HasFactory, HasUuids;

    protected $hidden = ['api_key'];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function servers(): HasMany
    {
        return $this->hasMany(Server::class);
    }

    public function client(): ?ClusterClient
    {
        if (! $this->api_url || $this->status !== 'available') {
            return null;
        }

        return new UncloudCluster(
            baseUrl: $this->api_url,
            apiKey: $this->api_key,
        );
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }

    /**
     * Fetch the cluster config from the cluster API.
     * Cached on the model instance after first access.
     */
    protected function clusterConfig(): Attribute
    {
        return Attribute::make(
            get: function (): ?Config {
                $client = $this->client();

                if (! $client) {
                    return null;
                }

                return $client->config();
            },
        )->shouldCache();
    }
}
