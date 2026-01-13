<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Server extends Model
{
    use HasFactory;

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function sshKey(): BelongsTo
    {
        return $this->belongsTo(SshKey::class);
    }

    public function provisionings(): HasMany
    {
        return $this->hasMany(Provisioning::class);
    }

    public function latestProvisioning(): HasOne
    {
        return $this->hasOne(Provisioning::class)->latestOfMany();
    }

    public function isProvisioned(): bool
    {
        return $this->cluster_machine_id !== null;
    }
}
