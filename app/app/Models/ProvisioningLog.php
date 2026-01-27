<?php

namespace App\Models;

use App\Observers\ProvisioningLogObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy([ProvisioningLogObserver::class])]
class ProvisioningLog extends Model
{
    use HasFactory;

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
