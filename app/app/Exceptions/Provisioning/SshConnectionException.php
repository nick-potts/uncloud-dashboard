<?php

namespace App\Exceptions\Provisioning;

use App\Models\Server;
use Exception;

class SshConnectionException extends Exception
{
    public function __construct(
        public readonly Server $server,
        string $message = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            $message ?: "Failed to connect to server {$server->host}",
            0,
            $previous
        );
    }
}
