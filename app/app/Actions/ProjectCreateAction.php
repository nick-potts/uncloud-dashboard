<?php

namespace App\Actions;

use App\Models\Project;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Webmozart\Assert\Assert;

class ProjectCreateAction
{
    public function __construct(
        private readonly GenerateRandomNameAction $generateRandomNameAction
    ) {}

    public function __invoke(Workspace $workspace, string $id, ?string $name, string $default_environment_id): Project
    {
        Assert::uuid($id, 'id must be a valid UUID');
        Assert::uuid($default_environment_id, 'default_environment_id must be a valid UUID');

        if (! $name) {
            for ($i = 0; $i < 5; $i++) {
                $name = ($this->generateRandomNameAction)();

                if (! $workspace->projects()->where('name', $name)->exists()) {
                    break;
                }

                $name = null;
            }

            if (! $name) {
                throw new \InvalidArgumentException('Name must be unique for this workspace');
            }
        }

        return DB::transaction(function () use ($workspace, $id, $name, $default_environment_id) {
            $project = $workspace
                ->projects()
                ->create([
                    'id' => $id,
                    'name' => $name,
                ]);

            $project->environments()->create([
                'id' => $default_environment_id,
                'name' => 'Production',
                'workspace_id' => $workspace->id,
            ]);

            $project->update(['default_environment_id' => $default_environment_id]);

            return $project;
        });
    }
}
