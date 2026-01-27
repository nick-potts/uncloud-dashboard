<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CanvasNodeUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'x' => ['sometimes', 'numeric'],
            'y' => ['sometimes', 'numeric'],
        ];
    }
}
