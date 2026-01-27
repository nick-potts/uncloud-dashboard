<?php

namespace App\Models;

use App\Enums\MembershipState;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Server extends Model
{
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'status' => MembershipState::class,
        ];
    }

    public function cluster(): BelongsTo
    {
        return $this->belongsTo(Cluster::class);
    }

    public function sshKey(): BelongsTo
    {
        return $this->belongsTo(SshKey::class);
    }

    protected function host(): Attribute
    {
        return Attribute::get(fn () => $this->public_ip ?? $this->management_ip);
    }
}
