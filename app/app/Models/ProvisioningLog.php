<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProvisioningLog extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'is_output' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function provisioning(): BelongsTo
    {
        return $this->belongsTo(Provisioning::class);
    }
}
