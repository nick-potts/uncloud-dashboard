<?php

namespace App\Data\Cluster;

use Spatie\LaravelData\Data;

/**
 * Port configuration for exposing a service.
 *
 * Union type: use either HTTP/HTTPS (hostname-based) or TCP/UDP (port-based).
 *
 * For HTTP/HTTPS:
 *   - hostname required, publishedPort not used
 *
 * For TCP/UDP:
 *   - publishedPort required, hostname not used
 */
class PortConfig extends Data
{
    public function __construct(
        public int $container_port,
        public string $protocol,
        public ?string $hostname = null,
        public ?int $published_port = null,
    ) {}
}
