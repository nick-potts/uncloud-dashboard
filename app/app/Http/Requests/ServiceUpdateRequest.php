<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ServiceUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => ['sometimes', 'nullable', 'string'],
            'replicas' => ['sometimes', 'integer', 'min:1'],
            'env' => ['sometimes', 'array'],
            'env.*' => ['nullable', 'string'],
            'labels' => ['sometimes', 'array'],
            'labels.*' => ['nullable', 'string'],
            'include' => ['sometimes', 'array'],
            'include.*' => ['string', 'in:committed_config,running_config'],
        ];
    }
}
