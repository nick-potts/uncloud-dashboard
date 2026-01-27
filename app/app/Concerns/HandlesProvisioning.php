<?php

namespace App\Concerns;

use App\Enums\ProvisioningStatus;
use Throwable;

trait HandlesProvisioning
{
    public function uniqueId(): string
    {
        return static::class.':'.$this->provisioning->id;
    }

    public function uniqueFor(): int
    {
        return 300;
    }

    public function failed(?Throwable $exception): void
    {
        $errorMessage = $exception?->getMessage() ?? 'Unknown error';

        $this->provisioning->logs()->create([
            'category' => 'error',
            'message' => $errorMessage,
            'is_output' => false,
            'created_at' => now(),
        ]);

        $this->provisioning->update([
            'status' => ProvisioningStatus::Failed,
            'error_message' => $errorMessage,
            'completed_at' => now(),
        ]);
    }

    protected function failProvisioning(string $message): void
    {
        $this->provisioning->update([
            'status' => ProvisioningStatus::Failed,
            'error_message' => $message,
            'completed_at' => now(),
        ]);
    }

    protected function parseLine(string $line): void
    {
        if (empty($line)) {
            return;
        }

        if (preg_match('/^\[api_url\]\s*(.+)$/', $line, $matches)) {
            $this->handleApiUrlLine(trim($matches[1]));

            return;
        }

        if (preg_match('/^\[([^\]]+)\]\s*(.+)$/', $line, $matches)) {
            $category = $matches[1];
            $message = $matches[2];

            $this->provisioning->logs()->create([
                'category' => str_replace(':output', '', $category),
                'message' => $message,
                'is_output' => str_contains($category, ':output'),
                'created_at' => now(),
            ]);
        }
    }

    protected function handleApiUrlLine(string $url): void
    {
        // No-op by default; override in jobs that need to capture the API URL.
    }

    protected static function writeKeyToTempFile(string $privateKey): string
    {
        $keyPath = tempnam(sys_get_temp_dir(), 'ssh_key_');
        file_put_contents($keyPath, $privateKey);
        chmod($keyPath, 0600);

        return $keyPath;
    }
}
