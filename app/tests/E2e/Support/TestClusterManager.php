<?php

declare(strict_types=1);

namespace Tests\E2e\Support;

use RuntimeException;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;

class TestClusterManager
{
    private const UCIND_BINARY = 'bin/ucind';

    private const UNCLOUD_API_BINARY = '../uncloud-api/tmp/main';

    private const CONFIG_PATH = '~/.config/uncloud/config.yaml';

    private const API_KEY = 'e2e-test-key';

    private ?string $clusterName = null;

    private ?Process $apiProcess = null;

    private ?int $apiPort = null;

    private ?string $tcpAddress = null;

    public function __construct(
        private string $basePath,
    ) {}

    public function isDockerAvailable(): bool
    {
        $process = Process::fromShellCommandline('docker info 2>/dev/null');
        $process->run();

        return $process->isSuccessful();
    }

    public function isUcindAvailable(): bool
    {
        return file_exists($this->basePath.'/'.self::UCIND_BINARY);
    }

    public function isUncloudApiAvailable(): bool
    {
        return file_exists($this->basePath.'/'.self::UNCLOUD_API_BINARY);
    }

    public function createCluster(string $name, int $machines = 1): void
    {
        $this->clusterName = $name;

        // Remove existing cluster if it exists
        $this->removeCluster($name);

        $binary = $this->basePath.'/'.self::UCIND_BINARY;
        $process = new Process([$binary, 'cluster', 'create', $name, '-m', (string) $machines]);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to create cluster: '.$process->getErrorOutput());
        }
    }

    public function removeCluster(?string $name = null): void
    {
        $name = $name ?? $this->clusterName;
        if ($name === null) {
            return;
        }

        $binary = $this->basePath.'/'.self::UCIND_BINARY;
        $process = new Process([$binary, 'cluster', 'rm', $name]);
        $process->setTimeout(60);
        $process->run();

        // Don't throw on error - cluster might not exist
    }

    public function getClusterTcpAddress(): string
    {
        $configPath = str_replace('~', getenv('HOME'), self::CONFIG_PATH);

        if (! file_exists($configPath)) {
            throw new RuntimeException('Uncloud config not found at: '.$configPath);
        }

        $config = Yaml::parseFile($configPath);

        if (! isset($config['contexts'][$this->clusterName])) {
            throw new RuntimeException("Cluster context '{$this->clusterName}' not found in config");
        }

        $context = $config['contexts'][$this->clusterName];

        if (empty($context['connections'])) {
            throw new RuntimeException("No connections found for cluster '{$this->clusterName}'");
        }

        $connection = $context['connections'][0];

        if (isset($connection['tcp'])) {
            return $connection['tcp'];
        }

        throw new RuntimeException("No TCP connection found for cluster '{$this->clusterName}'");
    }

    public function startApiServer(): void
    {
        $this->apiPort = $this->findAvailablePort();
        $this->tcpAddress = $this->getClusterTcpAddress();

        $binary = $this->basePath.'/'.self::UNCLOUD_API_BINARY;

        $this->apiProcess = new Process([$binary]);
        $this->apiProcess->setEnv([
            'UNCLOUD_API_PORT' => (string) $this->apiPort,
            'UNCLOUD_API_KEY' => self::API_KEY,
            'UNCLOUD_TCP_ADDRESS' => $this->tcpAddress,
        ]);

        $this->apiProcess->start();

        // Wait for API to be ready
        $maxWait = 10;
        $waited = 0;
        while ($waited < $maxWait) {
            try {
                $response = @file_get_contents("http://127.0.0.1:{$this->apiPort}/health");
                if ($response !== false) {
                    return;
                }
            } catch (\Throwable) {
                // Ignore and retry
            }
            usleep(500000); // 500ms
            $waited += 0.5;
        }

        $this->stopApiServer();
        throw new RuntimeException('uncloud-api failed to start within timeout. Output: '.$this->apiProcess->getErrorOutput());
    }

    public function stopApiServer(): void
    {
        if ($this->apiProcess !== null && $this->apiProcess->isRunning()) {
            $this->apiProcess->stop();
        }
        $this->apiProcess = null;
    }

    public function getApiBaseUrl(): string
    {
        if ($this->apiPort === null) {
            throw new RuntimeException('API server not started');
        }

        return "http://127.0.0.1:{$this->apiPort}";
    }

    public function getApiPort(): ?int
    {
        return $this->apiPort;
    }

    public function getApiKey(): string
    {
        return self::API_KEY;
    }

    public function cleanup(): void
    {
        $this->stopApiServer();

        if ($this->clusterName !== null) {
            $this->removeCluster($this->clusterName);
            $this->clusterName = null;
        }
    }

    private function findAvailablePort(): int
    {
        $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        socket_bind($socket, '127.0.0.1', 0);
        socket_getsockname($socket, $addr, $port);
        socket_close($socket);

        return $port;
    }
}
