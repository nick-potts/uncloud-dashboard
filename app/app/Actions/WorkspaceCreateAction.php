<?php

namespace App\Actions;

use App\Models\Workspace;
use Illuminate\Support\Str;

class WorkspaceCreateAction
{
    public function __invoke(?string $name = null): Workspace
    {
        $workspace = Workspace::query()
            ->create([
                'name' => $name ?? 'Default Workspace',
                'api_key' => Str::random(64),
            ]);

        if ($user = auth()->user()) {
            $workspace->users()->attach($user);
        }

        return $workspace;
    }
}
