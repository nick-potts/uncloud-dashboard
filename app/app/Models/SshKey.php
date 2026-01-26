<?php

namespace App\Models;

use App\Http\Resources\SshKeyResource;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SshKey extends Model
{
    use BroadcastsEvents, HasFactory, HasUuids;

    protected $hidden = ['private_key'];

    protected function casts(): array
    {
        return [
            'private_key' => 'encrypted',
        ];
    }

    public function broadcastOn(string $event): array
    {
        return [new PrivateChannel("workspaces.{$this->workspace_id}")];
    }

    public function broadcastWith(string $event): array
    {
        return ['model' => SshKeyResource::make($this)->resolve()];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
