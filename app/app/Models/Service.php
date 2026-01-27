<?php

namespace App\Models;

use App\Contracts\Canvasable;
use App\Contracts\ProvidesImage;
use App\Data\Cluster\PortConfig;
use App\Data\Service\ServiceConfigSnapshot;
use App\Enums\CanvasableType;
use App\Enums\DeploymentStatus;
use App\Enums\NodeDimentions;
use App\Enums\ServiceStatus;
use App\Http\Resources\ServiceResource;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Service extends Model implements Canvasable
{
    use BroadcastsEvents, HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'labels' => 'array',
        ];
    }

    public function broadcastOn(string $event): array
    {
        return [new PrivateChannel("workspaces.{$this->workspace_id}")];
    }

    public function broadcastWith(string $event): array
    {
        return ['model' => ServiceResource::make($this)->resolve()];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function environment(): BelongsTo
    {
        return $this->belongsTo(Environment::class);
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

    public function canvasNode(): MorphOne
    {
        return $this->morphOne(CanvasNode::class, 'canvasable');
    }

    public function deploymentConfigs(): HasMany
    {
        return $this->hasMany(DeploymentConfig::class);
    }

    public function latestDeploymentConfig(): HasOne
    {
        return $this->hasOne(DeploymentConfig::class)->ofMany([
            'committed_at' => 'max',
        ], function ($query) {
            $query->whereNot('status', DeploymentStatus::Failed);
        });
    }

    public function getDeployableImage(): ?string
    {
        $source = $this->imageSource;

        if ($source instanceof ProvidesImage) {
            return $source->getDeployableImage();
        }

        return null;
    }

    public function getStatus(): ServiceStatus
    {
        $latest = $this->latestDeploymentConfig;

        if (! $latest) {
            return ServiceStatus::Uncommitted;
        }

        if ($latest->status === DeploymentStatus::Deploying) {
            return ServiceStatus::Deploying;
        }

        if (! $latest->config->image) {
            return ServiceStatus::Offline;
        }

        return ServiceStatus::Online;
    }

    public function getStagedConfig(): ServiceConfigSnapshot
    {
        return ServiceConfigSnapshot::fromService($this);
    }

    public function getCommittedConfig(): ?ServiceConfigSnapshot
    {
        return $this->latestDeploymentConfig?->config;
    }

    public function getBaselineConfig(): ?ServiceConfigSnapshot
    {
        $deploying = $this->deploymentConfigs()
            ->where('status', DeploymentStatus::Deploying)
            ->latest('committed_at')
            ->first();

        if ($deploying) {
            return $deploying->config;
        }

        $pending = $this->deploymentConfigs()
            ->where('status', DeploymentStatus::Pending)
            ->latest('committed_at')
            ->first();

        if ($pending) {
            return $pending->config;
        }

        return $this->getRunningConfig();
    }

    public function getRunningConfig(): ?ServiceConfigSnapshot
    {
        $clusterConfig = $this->workspace->cluster?->cluster_config;

        if (! $clusterConfig) {
            return null;
        }

        $running = collect($clusterConfig->services)
            ->firstWhere('name', $this->name);

        if (! $running) {
            return null;
        }

        return new ServiceConfigSnapshot(
            image: $running->image,
            replicas: $running->replicas,
            env: $running->env,
            labels: $running->labels,
            httpEndpoints: collect($running->ports)
                ->filter(fn (PortConfig $p) => in_array($p->protocol, ['http', 'https']))
                ->map(fn (PortConfig $p) => [
                    'container_port' => $p->container_port,
                    'hostname' => $p->hostname,
                ])->values()->all(),
        );
    }

    public function type(): CanvasableType
    {
        return CanvasableType::Service;
    }

    public function width(): NodeDimentions
    {
        return NodeDimentions::ServiceWidth;
    }

    public function height(): NodeDimentions
    {
        return NodeDimentions::ServiceHeight;
    }
}
