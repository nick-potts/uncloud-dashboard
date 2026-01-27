<?php

namespace App\Http\Requests;

use App\Rules\NotExists;
use Illuminate\Foundation\Http\FormRequest;

class CanvasNodeStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['string', 'uuid', new NotExists('canvas_nodes', 'id')],
            'x' => ['required', 'numeric'],
            'y' => ['required', 'numeric'],
        ];
    }
}
