<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServerCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isProviderBased = $this->input('server_provider_id') !== null;

        return [
            'name' => ['required', 'string', 'max:255'],

            // Provider-based server fields
            'server_provider_id' => ['nullable', 'integer', 'exists:server_providers,id'],
            'region' => [Rule::requiredIf($isProviderBased), 'nullable', 'string', 'max:255'],
            'server_type' => [Rule::requiredIf($isProviderBased), 'nullable', 'string', 'max:255'],

            // Own server fields (required only if not provider-based)
            'host' => [Rule::requiredIf(! $isProviderBased), 'nullable', 'string', 'max:255'],
            'ssh_user' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'ssh_key_id' => [Rule::requiredIf(! $isProviderBased), 'nullable', 'integer', 'exists:ssh_keys,id'],
        ];
    }
}
