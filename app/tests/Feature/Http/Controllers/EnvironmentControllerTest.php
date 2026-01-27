<?php

use App\Models\Environment;
use App\Models\Project;
use App\Models\User;

beforeEach(function () {
    User::factory()->create();
});

it('lists environments in a project', function () {
    $project = Project::factory()->create();
    Environment::factory()->count(3)->sequence(
        ['name' => 'production'],
        ['name' => 'staging'],
        ['name' => 'development'],
    )->create([
        'workspace_id' => $project->workspace_id,
        'project_id' => $project->id,
    ]);

    $response = $this->getJson("/api/v1/projects/{$project->id}/environments");

    $response->assertOk()
        ->assertJsonCount(3);
});

it('shows a single environment', function () {
    $environment = Environment::factory()->create();

    $response = $this->getJson("/api/v1/environments/{$environment->id}");

    $response->assertOk()
        ->assertJsonPath('id', $environment->id);
});

it('returns empty collection for project with no environments', function () {
    $project = Project::factory()->create();

    $response = $this->getJson("/api/v1/projects/{$project->id}/environments");

    $response->assertOk()
        ->assertJsonCount(0);
});
