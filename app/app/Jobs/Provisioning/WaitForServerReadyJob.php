<?php

namespace App\Jobs\Provisioning;

use App\Enums\ProvisioningStatus;
use App\Models\Server;
use DateTime;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\Skip;
use Illuminate\Queue\Middleware\ThrottlesExceptions;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class WaitForServerReadyJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Server $server) {}

    /**
     * @return array<object>
     */
    public function middleware(): array
    {
        return [
            Skip::when(fn (): bool => $this->serverReady()),
            new WithoutOverlapping('server:'.$this->server->id),
            new ThrottlesExceptions(3, 5 * 60),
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
        return [15, 30, 60];
    }

    public function handle(): void
    {
        $provider = $this->server->serverProvider;

        if (! $provider) {
            throw new \RuntimeException('Server has no associated server provider');
        }

        // TODO: Implement server ready check
        // 1. Query the provider's API to check if server is ready
        // 2. Get the server's IP address if available
        // 3. Update the server's host field

        // For now, mark as failed since not implemented
        throw new \RuntimeException('Provider server ready check not yet implemented');
    }

    public function failed(?Throwable $exception): void
    {
        $this->server->latestProvisioning?->update([
            'status' => ProvisioningStatus::Failed,
            'completed_at' => now(),
        ]);
    }

    private function serverReady(): bool
    {
        // Server is ready when it has a host IP
        return $this->server->host !== null;
    }
}
