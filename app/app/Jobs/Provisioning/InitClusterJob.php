<?php

namespace App\Jobs\Provisioning;

use App\Enums\ProvisioningStatus;
use App\Exceptions\Provisioning\CommandFailedException;
use App\Models\Server;
use App\Support\ServerExecutor;
use DateTime;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\Skip;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class InitClusterJob implements ShouldQueue
{
    use Queueable;

    private const SSH_KEY_PATH = '/root/.ssh/uncloud_bootstrap_key';

    public function __construct(public Server $server) {}

    /**
     * @return array<object>
     */
    public function middleware(): array
    {
        return [
            Skip::when(fn (): bool => $this->clusterInitialized()),
            new WithoutOverlapping('workspace:'.$this->server->workspace_id),
        ];
    }

    public function retryUntil(): DateTime
    {
        return now()->addMinutes(10);
    }

    /**
     * @return array<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function handle(ServerExecutor $executor): void
    {
        $keyPath = self::SSH_KEY_PATH;

        // Wait for uncloud daemon to be ready
        $process = $executor->on($this->server)->run([
            'sleep 3',
            "uc machine init root@localhost -i {$keyPath}",
        ]);

        if (! $process->isSuccessful()) {
            throw new CommandFailedException(
                $this->server,
                'init cluster',
                $process->getErrorOutput()
            );
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->server->latestProvisioning?->update([
            'status' => ProvisioningStatus::Failed,
            'completed_at' => now(),
        ]);
    }

    private function clusterInitialized(): bool
    {
        // Cluster is initialized when the workspace has an api_url
        return $this->server->workspace->api_url !== null;
    }
}
