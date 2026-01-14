<?php

namespace App\Models;

use App\Contracts\ProvidesImage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Image extends Model implements ProvidesImage
{
    use HasFactory;

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function getDeployableImage(): string
    {
        if ($this->registry) {
            return "{$this->registry}/{$this->repository}:{$this->tag}";
        }

        return "{$this->repository}:{$this->tag}";
    }
}
