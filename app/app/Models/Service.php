<?php

namespace App\Models;

use App\Concerns\BroadcastsToWorkspace;
use App\Contracts\Canvasable;
use App\Contracts\ProvidesImage;
use App\Data\Cluster\ServiceConfig;
use App\Enums\CanvasableType;
use App\Enums\DeploymentStatus;
use App\Enums\NodeDimensions;
use App\Enums\ServiceStatus;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Service extends Model implements Canvasable
{
    use BroadcastsEvents, BroadcastsToWorkspace, HasFactory, HasUuids {
        BroadcastsToWorkspace::broadcastOn insteadof BroadcastsEvents;
    }

    protected function casts(): array
    {
        return [
            'labels' => 'array',
        ];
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
        $deployment = $this->environment->latestDeployment;

        if (! $deployment) {
            return ServiceStatus::Uncommitted;
        }

        if ($deployment->status === DeploymentStatus::Deploying) {
            return ServiceStatus::Deploying;
        }

        if ($deployment->status === DeploymentStatus::Failed) {
            return ServiceStatus::Failed;
        }

        $serviceConfig = $this->findInDeployment($deployment);

        if (! $serviceConfig?->image) {
            return ServiceStatus::Offline;
        }

        return ServiceStatus::Online;
    }

    public function getStagedConfig(): ServiceConfig
    {
        return ServiceConfig::fromService($this);
    }

    /** @return Attribute<?ServiceConfig, never> */
    protected function committedConfig(): Attribute
    {
        return Attribute::get(function (): ?ServiceConfig {
            $deployment = $this->environment->latestDeployment;

            return $this->findInDeployment($deployment);
        });
    }

    /** @return Attribute<?ServiceConfig, never> */
    protected function runningConfig(): Attribute
    {
        return Attribute::get(function (): ?ServiceConfig {
            $clusterConfig = $this->workspace->cluster?->cluster_config;

            if (! $clusterConfig) {
                return null;
            }

            return collect($clusterConfig->services)
                ->firstWhere('name', $this->name);
        });
    }

    public function type(): CanvasableType
    {
        return CanvasableType::Service;
    }

    public function width(): NodeDimensions
    {
        return NodeDimensions::ServiceWidth;
    }

    public function height(): NodeDimensions
    {
        return NodeDimensions::ServiceHeight;
    }

    private function findInDeployment(?Deployment $deployment): ?ServiceConfig
    {
        if (! $deployment) {
            return null;
        }

        return collect($deployment->config->services)
            ->firstWhere('name', $this->name);
    }
}
