<?php

namespace App\Http\Requests;

use App\Rules\NotExists;
use Illuminate\Foundation\Http\FormRequest;

class ServiceCreateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => ['string', 'uuid', 'required', new NotExists('services', 'id')],
            'environment_id' => ['required', 'string', 'exists:environments,id'],
            'name' => ['string', 'max:255'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
