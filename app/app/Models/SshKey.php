<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SshKey extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'private_key' => 'encrypted',
        ];
    }

    protected $hidden = [
        'private_key',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function servers(): HasMany
    {
        return $this->hasMany(Server::class);
    }
}
