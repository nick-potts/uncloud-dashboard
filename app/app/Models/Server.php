<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Server extends Model
{
    use HasFactory, HasUuids;

    public function cluster(): BelongsTo
    {
        return $this->belongsTo(Cluster::class);
    }

    public function sshKey(): BelongsTo
    {
        return $this->belongsTo(SshKey::class);
    }

    public function getHostAttribute(): ?string
    {
        return $this->public_ip ?? $this->management_ip;
    }
}
