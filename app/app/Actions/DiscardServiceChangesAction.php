<?php

namespace App\Actions;

use App\Models\Service;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DiscardServiceChangesAction
{
    public function __invoke(Service $service): void
    {
        $committed = $service->committed_config;

        if (! $committed) {
            throw new RuntimeException('Cannot discard - service has never been deployed');
        }

        DB::transaction(function () use ($service, $committed) {
            $service->update([
                'replicas' => $committed->replicas,
                'labels' => $committed->labels,
            ]);

            $service->envVars()->delete();
            foreach ($committed->env as $key => $value) {
                $service->envVars()->create(['key' => $key, 'value' => $value]);
            }

            $service->httpEndpoints()->delete();
            foreach ($committed->ports as $port) {
                $service->httpEndpoints()->create([
                    'container_port' => $port->container_port,
                    'hostname' => $port->hostname,
                ]);
            }
        });
    }
}
