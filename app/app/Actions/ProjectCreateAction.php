<?php

namespace App\Actions;

use App\Models\Project;
use App\Models\Workspace;

class ProjectCreateAction
{
    public function __construct(
        private readonly WorkspaceCreateAction $createWorkspaceAction,
        private readonly GenerateRandomNameAction $generateRandomNameAction
    ) {}

    public function __invoke(?Workspace $workspace, ?string $name = null): Project
    {
        $workspace = $workspace ?? ($this->createWorkspaceAction)();

        $project = $workspace
            ->projects()
            ->create([
                'name' => $name ?: ($this->generateRandomNameAction)()
            ]);

        $project->environments()->create([
            'name' => 'Production',
            'workspace_id' => $workspace->id,
        ]);

        return $project;
    }
}
