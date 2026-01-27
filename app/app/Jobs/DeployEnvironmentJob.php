<?php

namespace App\Jobs;

use App\Enums\DeploymentStatus;
use App\Models\Deployment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

class DeployEnvironmentJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Deployment $deployment,
    ) {}

    public function handle(): void
    {
        $client = $this->deployment->environment->project->workspace->cluster?->client();

        if (! $client) {
            throw new RuntimeException('Workspace has no cluster');
        }

        $client->deploy($this->deployment->config);

        $this->deployment->update(['status' => DeploymentStatus::Deployed]);
    }

    public function failed(Throwable $e): void
    {
        $this->deployment->update(['status' => DeploymentStatus::Failed]);
    }
}
