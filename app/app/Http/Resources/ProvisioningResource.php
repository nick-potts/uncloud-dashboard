<?php

namespace App\Http\Resources;

use App\Models\Provisioning;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Provisioning */
class ProvisioningResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $allLogs = $this->logs()->orderBy('id')->get();

        $getCategory = function (string $category) use ($allLogs): ?ProvisioningCategoryResource {
            $categoryLogs = $allLogs->where('category', $category);
            $latestMessage = $categoryLogs->where('is_output', false)->last();

            if (! $latestMessage) {
                return null;
            }

            return new ProvisioningCategoryResource([
                'message' => $latestMessage->message,
                'output' => $categoryLogs->where('is_output', true)->pluck('message')->values()->all(),
            ]);
        };

        return [
            'id' => (string) $this->id,
            'workspace_id' => (string) $this->workspace_id,
            'status' => $this->status,
            'started_at' => $this->started_at,
            'completed_at' => $this->completed_at,
            'error_message' => $this->error_message,
            'logs' => [
                'connecting' => $getCategory('connecting'),
                'verifying' => $getCategory('verifying'),
                'installing' => $getCategory('installing'),
                'initializing' => $getCategory('initializing'),
                'deploying' => $getCategory('deploying'),
                'ready' => $getCategory('ready'),
            ],
        ];
    }
}
