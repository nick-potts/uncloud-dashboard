<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SshKeyCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:1',
                'max:255',
                Rule::unique('ssh_keys', 'name')->where('workspace_id', $this->route('workspace')->id),
            ],
            'private_key' => ['required', 'string', 'min:100', 'regex:/^-----BEGIN (OPENSSH|RSA|DSA|EC|ENCRYPTED) PRIVATE KEY-----/'],
            'public_key' => ['required', 'string', 'min:50', 'regex:/^(ssh-rsa|ssh-ed25519|ssh-dss|ecdsa-sha2-nistp256|ecdsa-sha2-nistp384|ecdsa-sha2-nistp521) /'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please provide a name for this SSH key.',
            'name.min' => 'The key name must be at least 1 character.',
            'name.max' => 'The key name cannot exceed 255 characters.',
            'name.unique' => 'An SSH key with this name already exists in this workspace.',
            'private_key.required' => 'Please provide the private key.',
            'private_key.min' => 'The private key appears to be incomplete.',
            'private_key.regex' => 'The private key must be a valid PEM-formatted SSH private key.',
            'public_key.required' => 'Please provide the public key.',
            'public_key.min' => 'The public key appears to be incomplete.',
            'public_key.regex' => 'The public key must be a valid SSH public key (e.g., ssh-rsa, ssh-ed25519).',
        ];
    }
}
