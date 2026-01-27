<?php

namespace App\Models;

use App\Contracts\Canvasable;
use App\Http\Resources\CanvasNodeResource;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CanvasNode extends Model
{
    use BroadcastsEvents, HasFactory, HasUuids;

    /**
     * @return MorphTo<Canvasable, $this>
     */
    public function canvasable(): MorphTo
    {
        return $this->morphTo();
    }

    public function broadcastOn(string $event): array
    {
        return [new PrivateChannel("workspaces.{$this->canvasable->workspace_id}")];
    }

    public function broadcastWith(string $event): array
    {
        return ['model' => CanvasNodeResource::make($this)->resolve()];
    }
}
