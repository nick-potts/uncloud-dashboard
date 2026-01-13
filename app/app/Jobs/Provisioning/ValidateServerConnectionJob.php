<?php

namespace App\Jobs\Provisioning;

use App\Enums\ProvisioningStatus;
use App\Exceptions\Provisioning\SshConnectionException;
use App\Models\Server;
use App\Support\ServerExecutor;
use DateTime;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class ValidateServerConnectionJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Server $server) {}

    /**
     * @return array<object>
     */
    public function middleware(): array
    {
        return [
            new WithoutOverlapping('server:'.$this->server->id),
        ];
    }

    public function retryUntil(): DateTime
    {
        return now()->addMinutes(5);
    }

    /**
     * @return array<int>
     */
    public function backoff(): array
    {
        return [5, 15, 30];
    }

    public function handle(ServerExecutor $executor): void
    {
        $process = $executor->on($this->server)->run(['echo "connection ok"']);

        if (! $process->isSuccessful()) {
            throw new SshConnectionException(
                $this->server,
                'SSH connection test failed: '.$process->getErrorOutput()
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
}
