<?php

namespace App\Actions;

use App\Models\Environment;
use App\Models\Service;

readonly class ServiceCreateAction
{
    public function __construct(
        private GenerateRandomNameAction $generateRandomNameAction
    ) {}

    public function __invoke(Environment $environment, ?string $name = null, ?string $id = null): Service
    {
        return Service::query()
            ->create([
                'id' => $id ?? \Str::uuid7(),
                'name' => $name ?: ($this->generateRandomNameAction)(),
                'workspace_id' => $environment->workspace_id,
                'project_id' => $environment->project_id,
                'environment_id' => $environment->id,
            ])
            ->refresh();
    }
}
