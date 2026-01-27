<?php

use App\Models\Environment;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;

beforeEach(function () {
    User::factory()->create();
});

it('lists projects in a workspace', function () {
    $workspace = Workspace::factory()->create();
    Project::factory()->count(3)->create(['workspace_id' => $workspace->id]);

    $response = $this->getJson("/api/v1/workspaces/{$workspace->id}/projects");

    $response->assertOk()
        ->assertJsonCount(3);
});

it('creates a project via store endpoint', function () {
    $workspace = Workspace::factory()->create();
    $projectId = fake()->uuid();
    $environmentId = fake()->uuid();

    $response = $this->postJson("/api/v1/workspaces/{$workspace->id}/projects", [
        'id' => $projectId,
        'default_environment_id' => $environmentId,
        'maybe_name' => 'My Project',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('id', $projectId);

    expect(Project::find($projectId))->not->toBeNull();
});

it('shows a project with relationships', function () {
    $project = Project::factory()->create();
    Environment::factory()->count(2)->sequence(
        ['name' => 'production'],
        ['name' => 'staging'],
    )->create([
        'workspace_id' => $project->workspace_id,
        'project_id' => $project->id,
    ]);

    $response = $this->getJson("/api/v1/projects/{$project->id}");

    $response->assertOk()
        ->assertJsonPath('id', $project->id);
});

it('returns validation errors for missing required fields', function () {
    $workspace = Workspace::factory()->create();

    $response = $this->postJson("/api/v1/workspaces/{$workspace->id}/projects", []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['id', 'default_environment_id']);
});
