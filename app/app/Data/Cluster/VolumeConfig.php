<?php

namespace App\Data\Cluster;

use Spatie\LaravelData\Data;

/**
 * Volume mount for a service container.
 * Supports bind mounts (host_path), named volumes (volume_name), and tmpfs.
 */
class VolumeConfig extends Data
{
    public function __construct(
        public string $container_path,
        public ?string $type = null,
        public ?string $host_path = null,
        public ?string $volume_name = null,
        public ?int $tmpfs_size = null,
        public bool $read_only = false,
    ) {}

    /**
     * Create a bind mount from host path to container path.
     */
    public static function bind(string $hostPath, string $containerPath, bool $readOnly = false): self
    {
        return new self(
            container_path: $containerPath,
            type: 'bind',
            host_path: $hostPath,
            read_only: $readOnly,
        );
    }

    /**
     * Create a named Docker volume mount.
     */
    public static function volume(string $volumeName, string $containerPath, bool $readOnly = false): self
    {
        return new self(
            container_path: $containerPath,
            type: 'volume',
            volume_name: $volumeName,
            read_only: $readOnly,
        );
    }

    /**
     * Create a tmpfs mount.
     */
    public static function tmpfs(string $containerPath, ?int $sizeBytes = null): self
    {
        return new self(
            container_path: $containerPath,
            type: 'tmpfs',
            tmpfs_size: $sizeBytes,
        );
    }
}
