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

class SetupSshJob implements ShouldQueue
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
            Skip::when(fn (): bool => $this->sshKeyExists()),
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
        $keyPath = self::SSH_KEY_PATH;

        $process = $executor->on($this->server)->run([
            "[ -f {$keyPath} ] || ssh-keygen -t ed25519 -f {$keyPath} -N '' -q",
            "grep -qF \"$(cat {$keyPath}.pub)\" /root/.ssh/authorized_keys 2>/dev/null || cat {$keyPath}.pub >> /root/.ssh/authorized_keys",
            'chmod 600 /root/.ssh/authorized_keys',
        ]);

        if (! $process->isSuccessful()) {
            throw new CommandFailedException(
                $this->server,
                'setup ssh',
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

    private function sshKeyExists(): bool
    {
        return app(ServerExecutor::class)->on($this->server)->fileExists(self::SSH_KEY_PATH);
    }
}
