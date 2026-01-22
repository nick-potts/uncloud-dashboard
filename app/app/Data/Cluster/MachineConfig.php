<?php

namespace App\Data\Cluster;

use Spatie\LaravelData\Data;

class MachineConfig extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $publicIp,
        public ?string $managementIp,
        public ?string $subnet,
        public string $status,
    ) {}

    /**
     * @param array{
     *     machine: array{
     *         id: string,
     *         name: string,
     *         network?: array{
     *             subnet?: array{ip: array{ip: string}, bits: int},
     *             management_ip?: array{ip: string},
     *         },
     *         public_ip?: array{ip: string},
     *     },
     *     state: int,
     * } $data
     */
    public static function fromApiResponse(array $data): self
    {
        $machine = $data['machine'];
        $network = $machine['network'] ?? [];

        return new self(
            id: $machine['id'],
            name: $machine['name'],
            publicIp: self::decodeIp($machine['public_ip']['ip'] ?? null),
            managementIp: self::decodeIp($network['management_ip']['ip'] ?? null),
            subnet: self::decodeSubnet($network['subnet'] ?? null),
            status: self::mapState($data['state']),
        );
    }

    private static function decodeIp(?string $base64): ?string
    {
        if ($base64 === null) {
            return null;
        }

        $bytes = base64_decode($base64);
        if ($bytes === false) {
            return null;
        }

        $length = strlen($bytes);

        if ($length === 4) {
            return implode('.', array_map('ord', str_split($bytes)));
        }

        if ($length === 16) {
            return inet_ntop($bytes);
        }

        return null;
    }

    /**
     * @param  array{ip: array{ip: string}, bits: int}|null  $subnet
     */
    private static function decodeSubnet(?array $subnet): ?string
    {
        if ($subnet === null) {
            return null;
        }

        $ip = self::decodeIp($subnet['ip']['ip'] ?? null);
        if ($ip === null) {
            return null;
        }

        return $ip.'/'.$subnet['bits'];
    }

    private static function mapState(int $state): string
    {
        return match ($state) {
            0 => 'pending',
            1 => 'running',
            2 => 'stopped',
            3 => 'error',
            default => 'unknown',
        };
    }
}
