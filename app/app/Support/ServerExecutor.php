<?php

namespace App\Support;

use App\Models\Server;
use Spatie\Ssh\Ssh;
use Symfony\Component\Process\Process;

class ServerExecutor
{
    private ?Server $server = null;

    private ?string $keyPath = null;

    public function on(Server $server): self
    {
        $this->server = $server;

        return $this;
    }

    /**
     * Execute commands on the server via SSH.
     *
     * @param  array<string>  $commands
     */
    public function run(array $commands): Process
    {
        return $this->withSsh(fn (Ssh $ssh) => $ssh->execute($commands));
    }

    /**
     * Check if a command exists on the server.
     */
    public function commandExists(string $command): bool
    {
        return $this->run(["which {$command}"])->isSuccessful();
    }

    /**
     * Check if a file exists on the server.
     */
    public function fileExists(string $path): bool
    {
        return $this->run(["test -f {$path}"])->isSuccessful();
    }

    /**
     * Upload a file to the server.
     */
    public function upload(string $localPath, string $remotePath): void
    {
        $this->withSsh(fn (Ssh $ssh) => $ssh->upload($localPath, $remotePath));
    }

    /**
     * Execute a callback with a configured SSH connection.
     *
     * @template T
     *
     * @param  callable(Ssh): T  $callback
     * @return T
     */
    private function withSsh(callable $callback): mixed
    {
        if (! $this->server) {
            throw new \RuntimeException('No server set. Call on() first.');
        }

        $this->keyPath = $this->writeKeyToTempFile($this->server->sshKey->private_key);

        try {
            $ssh = Ssh::create($this->server->ssh_user, $this->server->host)
                ->usePrivateKey($this->keyPath)
                ->usePort($this->server->port)
                ->disableStrictHostKeyChecking();

            return $callback($ssh);
        } finally {
            $this->cleanup();
        }
    }

    private function writeKeyToTempFile(string $privateKey): string
    {
        $keyPath = tempnam(sys_get_temp_dir(), 'ssh_key_');
        file_put_contents($keyPath, $privateKey);
        chmod($keyPath, 0600);

        return $keyPath;
    }

    private function cleanup(): void
    {
        if ($this->keyPath && file_exists($this->keyPath)) {
            unlink($this->keyPath);
            $this->keyPath = null;
        }
    }
}
