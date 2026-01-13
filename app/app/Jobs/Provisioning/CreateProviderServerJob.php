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

class CreateProviderServerJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Server $server) {}

    /**
     * @return array<object>
     */
    public function middleware(): array
    {
        return [
            Skip::when(fn (): bool => $this->serverCreated()),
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
        return [10, 30, 60];
    }

    public function handle(): void
    {
        $provider = $this->server->serverProvider;

        if (! $provider) {
            throw new \RuntimeException('Server has no associated server provider');
        }

        // TODO: Implement provider server creation
        // 1. Get the provider client from the server provider type
        // 2. Use the provider's API to create a server with the specified region and server_type
        // 3. Wait for the server to be ready
        // 4. Get the server's IP address and update the server's host field
        // 5. Store the provider's server ID in provider_server_id

        // For now, mark as failed since not implemented
        throw new \RuntimeException('Provider server creation not yet implemented');
    }

    public function failed(?Throwable $exception): void
    {
        $this->server->latestProvisioning?->update([
            'status' => ProvisioningStatus::Failed,
            'completed_at' => now(),
        ]);
    }

    private function serverCreated(): bool
    {
        // Server is created when it has a provider_server_id and host
        return $this->server->provider_server_id !== null
            && $this->server->host !== null;
    }
}
