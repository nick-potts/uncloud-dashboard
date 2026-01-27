<?php

namespace App\Concerns;

use Illuminate\Broadcasting\PrivateChannel;

trait BroadcastsToWorkspace
{
    public function broadcastOn(string $event): array
    {
        return [new PrivateChannel("workspaces.{$this->broadcastWorkspaceId()}")];
    }

    public function broadcastWith(string $event): array
    {
        $resourceClass = $this->broadcastResourceClass();

        return ['model' => $resourceClass::make($this)->resolve()];
    }

    protected function broadcastWorkspaceId(): string
    {
        return $this->workspace_id;
    }

    /** @return class-string<\Illuminate\Http\Resources\Json\JsonResource> */
    protected function broadcastResourceClass(): string
    {
        $model = class_basename(static::class);

        return "App\\Http\\Resources\\{$model}Resource";
    }
}
