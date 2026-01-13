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

class DeployUncloudApiJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Server $server) {}

    /**
     * @return array<object>
     */
    public function middleware(): array
    {
        return [
            Skip::when(fn (): bool => $this->uncloudApiRunning()),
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
        $apiKey = $this->server->workspace->api_key;
        $image = config('uncloud.api_image', 'ghcr.io/uncloud-dashboard/uncloud-api:latest');

        $process = $executor->on($this->server)->run([
            "uc run --name uncloud-api -e UNCLOUD_API_KEY={$apiKey} -v /run/uncloud/uncloud.sock:/run/uncloud/uncloud.sock -p 8080/http {$image}",
        ]);

        if (! $process->isSuccessful()) {
            throw new CommandFailedException(
                $this->server,
                'deploy uncloud-api',
                $process->getErrorOutput()
            );
        }

        // Update workspace with API URL
        $this->server->workspace->update([
            'api_url' => "http://{$this->server->host}:8080",
        ]);

        // Mark provisioning complete
        $this->server->latestProvisioning?->update([
            'status' => ProvisioningStatus::Completed,
            'completed_at' => now(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->server->latestProvisioning?->update([
            'status' => ProvisioningStatus::Failed,
            'completed_at' => now(),
        ]);
    }

    private function uncloudApiRunning(): bool
    {
        $process = app(ServerExecutor::class)->on($this->server)->run(['uc service ls | grep uncloud-api']);

        return $process->isSuccessful();
    }
}
