<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin array{message: string, output: string[]} */
class ProvisioningCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'message' => $this->resource['message'],
            /** @var string[] $output */
            'output' => $this->resource['output'],
        ];
    }
}
