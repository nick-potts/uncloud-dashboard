<?php

namespace App\Exceptions\Provisioning;

use App\Models\Server;
use Exception;

class CommandFailedException extends Exception
{
    public function __construct(
        public readonly Server $server,
        public readonly string $command,
        public readonly string $output,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            "Command failed on server {$server->host}: {$output}",
            0,
            $previous
        );
    }
}
