<?php

namespace App\Http\Requests;

use App\Rules\NotExists;
use Illuminate\Foundation\Http\FormRequest;

class ProjectCreateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'maybe_name' => ['string', 'min:3', 'max:255'],
            'id' => ['required', 'uuid', new NotExists('projects', 'id')],
            'default_environment_id' => ['required', 'uuid', new NotExists('environments', 'id')],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
