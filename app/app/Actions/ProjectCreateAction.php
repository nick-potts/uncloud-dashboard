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

        $project = Project::query()
            ->create([
                'name' => ! empty($name) ? $name : ($this->generateRandomNameAction)(),
                'workspace_id' => $workspace->id,
            ]);

        $project->environments()->create([
            'name' => 'Production',
            'workspace_id' => $workspace->id,
        ]);

        $project->load('services');

        return $project;
    }
}
