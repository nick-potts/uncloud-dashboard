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
use Illuminate\Support\Facades\Http;
use Throwable;

class JoinClusterJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Server $server) {}

    /**
     * @return array<object>
     */
    public function middleware(): array
    {
        return [
            Skip::when(fn (): bool => $this->serverJoined()),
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
        $workspace = $this->server->workspace;

        if (! $workspace->api_url) {
            throw new \RuntimeException(
                'Cannot add machine: cluster has not been bootstrapped yet (no api_url).'
            );
        }

        $response = Http::withToken($workspace->api_key)
            ->timeout(300)
            ->post($workspace->api_url.'/machines/add', [
                'address' => sprintf('%s@%s:%d', $this->server->ssh_user, $this->server->host, $this->server->port),
                'ssh_key' => $this->server->sshKey->private_key,
                'name' => $this->server->name,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException(
                'Failed to add machine: '.$response->body()
            );
        }

        $data = $response->json();

        if (! empty($data['machine_id'])) {
            $this->server->update(['cluster_machine_id' => $data['machine_id']]);
        }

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

    private function serverJoined(): bool
    {
        return $this->server->cluster_machine_id !== null;
    }
}
