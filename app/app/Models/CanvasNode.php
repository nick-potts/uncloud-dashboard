<?php

namespace App\Models;

use App\Concerns\BroadcastsToWorkspace;
use App\Contracts\Canvasable;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CanvasNode extends Model
{
    use BroadcastsEvents, BroadcastsToWorkspace, HasFactory, HasUuids {
        BroadcastsToWorkspace::broadcastOn insteadof BroadcastsEvents;
    }

    /**
     * @return MorphTo<Canvasable, $this>
     */
    public function canvasable(): MorphTo
    {
        return $this->morphTo();
    }

    protected function broadcastWorkspaceId(): string
    {
        return $this->canvasable->workspace_id;
    }
}
