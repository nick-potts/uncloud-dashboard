<?php

namespace App\Services;

use App\Data\Service\ConfigChange;
use App\Data\Service\ServiceConfigSnapshot;

class ConfigDiffer
{
    /**
     * @return ConfigChange[]
     */
    public function diff(?ServiceConfigSnapshot $from, ServiceConfigSnapshot $to): array
    {
        if (! $from) {
            return [];
        }

        $changes = [];

        if ($from->image !== $to->image) {
            $changes[] = new ConfigChange(
                field: 'image',
                label: 'Image',
                category: 'source',
                type: $this->changeType($from->image, $to->image),
                from: $from->image,
                to: $to->image,
            );
        }

        if ($from->replicas !== $to->replicas) {
            $changes[] = new ConfigChange(
                field: 'replicas',
                label: 'Replicas',
                category: 'scaling',
                type: 'modified',
                from: $from->replicas,
                to: $to->replicas,
            );
        }

        $changes = array_merge($changes, $this->diffKeyValue(
            $from->env,
            $to->env,
            'env',
            'environment'
        ));

        $changes = array_merge($changes, $this->diffKeyValue(
            $from->labels,
            $to->labels,
            'labels',
            'metadata'
        ));

        $changes = array_merge($changes, $this->diffEndpoints(
            $from->httpEndpoints,
            $to->httpEndpoints
        ));

        return $changes;
    }

    private function changeType(mixed $from, mixed $to): string
    {
        if ($from === null && $to !== null) {
            return 'added';
        }

        if ($from !== null && $to === null) {
            return 'removed';
        }

        return 'modified';
    }

    /**
     * @param  array<string, string>  $from
     * @param  array<string, string>  $to
     * @return ConfigChange[]
     */
    private function diffKeyValue(array $from, array $to, string $prefix, string $category): array
    {
        $changes = [];
        $allKeys = array_unique([...array_keys($from), ...array_keys($to)]);

        foreach ($allKeys as $key) {
            $fromVal = $from[$key] ?? null;
            $toVal = $to[$key] ?? null;

            if ($fromVal !== $toVal) {
                $changes[] = new ConfigChange(
                    field: "{$prefix}.{$key}",
                    label: $key,
                    category: $category,
                    type: $this->changeType($fromVal, $toVal),
                    from: $fromVal,
                    to: $toVal,
                );
            }
        }

        return $changes;
    }

    /**
     * @param  array<array{container_port: int, hostname: string}>  $from
     * @param  array<array{container_port: int, hostname: string}>  $to
     * @return ConfigChange[]
     */
    private function diffEndpoints(array $from, array $to): array
    {
        $fromByPort = collect($from)->keyBy('container_port');
        $toByPort = collect($to)->keyBy('container_port');
        $changes = [];

        foreach ($toByPort as $port => $endpoint) {
            if (! $fromByPort->has($port)) {
                $changes[] = new ConfigChange(
                    field: "httpEndpoints.{$port}",
                    label: "Port {$port}",
                    category: 'networking',
                    type: 'added',
                    from: null,
                    to: $endpoint,
                );
            } elseif ($fromByPort[$port] != $endpoint) {
                $changes[] = new ConfigChange(
                    field: "httpEndpoints.{$port}",
                    label: "Port {$port}",
                    category: 'networking',
                    type: 'modified',
                    from: $fromByPort[$port],
                    to: $endpoint,
                );
            }
        }

        foreach ($fromByPort as $port => $endpoint) {
            if (! $toByPort->has($port)) {
                $changes[] = new ConfigChange(
                    field: "httpEndpoints.{$port}",
                    label: "Port {$port}",
                    category: 'networking',
                    type: 'removed',
                    from: $endpoint,
                    to: null,
                );
            }
        }

        return $changes;
    }
}
