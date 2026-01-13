<?php

namespace App\Actions;

use Spatie\Ssh\Ssh;

class ValidateServer
{
    /**
     * Validate a server before adding it to a workspace.
     *
     * @throws \RuntimeException If validation fails
     */
    public function __invoke(
        string $host,
        string $privateKey,
        string $user = 'root',
        int $port = 22
    ): void {
        $keyPath = $this->writeKeyToTempFile($privateKey);

        try {
            $ssh = Ssh::create($user, $host)
                ->usePrivateKey($keyPath)
                ->usePort($port)
                ->disableStrictHostKeyChecking()
                ->setTimeout(10);

            $this->checkConnectivity($ssh, $user, $host, $port);
            $this->checkHardwareRequirements($ssh);
            $this->checkCurlInstalled($ssh);
            $this->checkNotInCluster($ssh);
        } finally {
            unlink($keyPath);
        }
    }

    private function checkConnectivity(Ssh $ssh, string $user, string $host, int $port): void
    {
        try {
            $process = $ssh->execute(['echo "ok"']);

            if (! $process->isSuccessful()) {
                throw new \RuntimeException(
                    'SSH connection failed: '.$process->getErrorOutput()
                );
            }
        } catch (\Symfony\Component\Process\Exception\ProcessTimedOutException $e) {
            throw new \RuntimeException(
                "SSH connection timed out. Could not reach {$user}@{$host}:{$port}"
            );
        }
    }

    private function checkNotInCluster(Ssh $ssh): void
    {
        $process = $ssh->execute(['test -S /run/uncloud/uncloud.sock && echo "exists" || echo "not_found"']);

        if (str_contains($process->getOutput(), 'exists')) {
            throw new \RuntimeException(
                'Server is already part of a cluster. The uncloud daemon is running on this machine.'
            );
        }
    }

    private function checkHardwareRequirements(Ssh $ssh): void
    {
        // Check RAM in MB (skip if command unavailable)
        $process = $ssh->execute(["free -m | awk '/^Mem:/{print \$2}'"]);
        if ($process->isSuccessful()) {
            $ramMb = (int) trim($process->getOutput());
            if ($ramMb > 0 && $ramMb < 512) {
                throw new \RuntimeException(
                    "Server does not meet minimum requirements: at least 512MB RAM required (found: {$ramMb}MB)"
                );
            }
        }

        // Check disk space in GB (skip if command unavailable)
        $process = $ssh->execute(["df -BG / | awk 'NR==2{print \$4}' | tr -d 'G'"]);
        if ($process->isSuccessful()) {
            $diskGb = (int) trim($process->getOutput());
            if ($diskGb > 0 && $diskGb < 10) {
                throw new \RuntimeException(
                    "Server does not meet minimum requirements: at least 10GB disk space required (found: {$diskGb}GB available)"
                );
            }
        }
    }

    private function checkCurlInstalled(Ssh $ssh): void
    {
        $process = $ssh->execute(['command -v curl']);

        if (! $process->isSuccessful() || empty(trim($process->getOutput()))) {
            throw new \RuntimeException(
                'Server does not have curl installed. Please install curl before proceeding.'
            );
        }
    }

    private function writeKeyToTempFile(string $privateKey): string
    {
        $keyPath = tempnam(sys_get_temp_dir(), 'ssh_key_');
        file_put_contents($keyPath, $privateKey);
        chmod($keyPath, 0600);

        return $keyPath;
    }
}
