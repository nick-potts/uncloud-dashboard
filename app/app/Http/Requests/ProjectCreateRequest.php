<?php

namespace App\Http\Requests;

use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;

class ProjectCreateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'workspace_id' => 'string|exists:workspaces,id',
            'name' => 'string|max:255',
        ];
    }

    public function authorize(): bool
    {
        return true;
    }

    public function workspaceOrNull(): ?Workspace
    {
        return $this->has('workspace_id') ? Workspace::findOrFail($this->input('workspace_id')) : null;
    }
}
