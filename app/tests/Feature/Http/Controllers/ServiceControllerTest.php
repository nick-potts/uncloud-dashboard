<?php

use App\Data\Cluster\Config;
use App\Data\Cluster\ServiceConfig;
use App\Enums\DeploymentStatus;
use App\Models\Deployment;
use App\Models\Environment;
use App\Models\Image;
use App\Models\Service;
use App\Models\ServiceEndpointHttp;
use App\Models\User;
use App\Models\Workspace;

beforeEach(function () {
    User::factory()->create();
});

it('updates replicas', function () {
    $replicas = 3;
    $service = Service::factory()->create(['replicas' => 1]);

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'replicas' => $replicas,
    ]);

    $response->assertOk()
        ->assertJsonPath('config.replicas', $replicas);
    expect($service->fresh()->replicas)->toBe($replicas);
});

it('updates env vars', function () {
    $service = Service::factory()->create();
    $service->envVars()->create(['key' => 'OLD_KEY', 'value' => 'old']);

    $env = ['APP_ENV' => 'production', 'DEBUG' => 'true'];

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'env' => $env,
    ]);

    $response->assertOk();
    $envVars = $service->fresh()->envVars->pluck('value', 'key')->all();
    expect($envVars)->toBe($env);
});

it('removes env vars with null value', function () {
    $service = Service::factory()->create();
    $service->envVars()->create(['key' => 'APP_ENV', 'value' => 'production']);

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'env' => ['APP_ENV' => null],
    ]);

    $response->assertOk();
    expect($service->fresh()->envVars)->toHaveCount(0);
});

it('updates image', function () {
    $workspace = Workspace::factory()->create();
    $service = Service::factory()->create(['workspace_id' => $workspace->id]);
    $image = 'nginx:2.0';

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'image' => $image,
    ]);

    $response->assertOk();
    $fresh = $service->fresh();
    expect($fresh->imageSource)->toBeInstanceOf(Image::class)
        ->and($fresh->getDeployableImage())->toBe($image);
});

it('updates image with registry', function () {
    $workspace = Workspace::factory()->create();
    $service = Service::factory()->create(['workspace_id' => $workspace->id]);
    $image = 'ghcr.io/myorg/myapp:v1.0';

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'image' => $image,
    ]);

    $response->assertOk();
    expect($service->fresh()->getDeployableImage())->toBe($image);
});

it('clears image when set to null', function () {
    $workspace = Workspace::factory()->create();
    $service = Service::factory()->withImage()->create(['workspace_id' => $workspace->id]);

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'image' => null,
    ]);

    $response->assertOk();
    expect($service->fresh()->getDeployableImage())->toBeNull();
});

it('updates labels', function () {
    $service = Service::factory()->create(['labels' => ['old' => 'val']]);
    $labels = ['app' => 'web', 'env' => 'prod'];

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'labels' => $labels,
    ]);

    $response->assertOk();
    expect($service->fresh()->labels)->toBe($labels);
});

it('rejects invalid replicas', function () {
    $service = Service::factory()->create();

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'replicas' => 0,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('replicas');
});

it('rejects non-integer replicas', function () {
    $service = Service::factory()->create();

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'replicas' => 'three',
    ]);

    $response->assertUnprocessable();
});

it('returns config as plain typed object', function () {
    $workspace = Workspace::factory()->create();
    $image = Image::factory()->create([
        'workspace_id' => $workspace->id,
        'registry' => null,
        'repository' => 'nginx',
        'tag' => 'latest',
    ]);

    $service = Service::factory()->create([
        'workspace_id' => $workspace->id,
        'name' => 'web',
        'image_source_type' => Image::class,
        'image_source_id' => $image->id,
        'replicas' => 2,
        'labels' => ['app' => 'web'],
    ]);
    $service->envVars()->create(['key' => 'APP_ENV', 'value' => 'prod']);

    $response = $this->getJson("/api/v1/services/{$service->id}");

    $response->assertOk()
        ->assertJsonPath('config.name', 'web')
        ->assertJsonPath('config.image', 'nginx:latest')
        ->assertJsonPath('config.replicas', 2)
        ->assertJsonPath('config.env', ['APP_ENV' => 'prod'])
        ->assertJsonPath('config.labels', ['app' => 'web'])
        ->assertJsonPath('config.ports', [])
        ->assertJsonPath('config.volumes', []);
});

it('excludes committed_config and running_config without include param', function () {
    $service = Service::factory()->create();

    $response = $this->getJson("/api/v1/services/{$service->id}");

    $response->assertOk()
        ->assertJsonMissingPath('committed_config')
        ->assertJsonMissingPath('running_config');
});

it('returns committed_config when included', function () {
    $environment = Environment::factory()->create();
    $workspace = $environment->workspace;
    $image = Image::factory()->create([
        'workspace_id' => $workspace->id,
        'registry' => null,
        'repository' => 'nginx',
        'tag' => '2.0',
    ]);

    $service = Service::factory()->create([
        'workspace_id' => $workspace->id,
        'environment_id' => $environment->id,
        'name' => 'web',
        'image_source_type' => Image::class,
        'image_source_id' => $image->id,
        'replicas' => 3,
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(name: 'web', image: 'nginx:1.0', replicas: 1),
        ]),
    ]);

    $response = $this->getJson("/api/v1/services/{$service->id}?include[]=committed_config");

    $response->assertOk()
        ->assertJsonPath('config.image', 'nginx:2.0')
        ->assertJsonPath('config.replicas', 3)
        ->assertJsonPath('committed_config.image', 'nginx:1.0')
        ->assertJsonPath('committed_config.replicas', 1)
        ->assertJsonPath('committed_config.name', 'web');
});

it('returns null committed_config when no deployment exists', function () {
    $service = Service::factory()->create();

    $response = $this->getJson("/api/v1/services/{$service->id}?include[]=committed_config&include[]=running_config");

    $response->assertOk()
        ->assertJsonPath('committed_config', null)
        ->assertJsonPath('running_config', null);
});

it('returns null running_config when no cluster config exists', function () {
    $environment = Environment::factory()->create();

    $service = Service::factory()->create([
        'workspace_id' => $environment->workspace_id,
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(name: 'web', image: 'nginx:1.0'),
        ]),
    ]);

    $response = $this->getJson("/api/v1/services/{$service->id}?include[]=committed_config&include[]=running_config");

    $response->assertOk()
        ->assertJsonPath('committed_config.image', 'nginx:1.0')
        ->assertJsonPath('running_config', null);
});

it('returns ports in config via resource', function () {
    $environment = Environment::factory()->create();

    $service = Service::factory()->create([
        'workspace_id' => $environment->workspace_id,
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);

    ServiceEndpointHttp::factory()->create([
        'service_id' => $service->id,
        'container_port' => 80,
        'hostname' => 'api.example.com',
    ]);

    $response = $this->getJson("/api/v1/services/{$service->id}");

    $response->assertOk()
        ->assertJsonPath('config.ports.0.container_port', 80)
        ->assertJsonPath('config.ports.0.hostname', 'api.example.com')
        ->assertJsonPath('config.ports.0.protocol', 'https');
});

it('returns committed_config with env from deployment snapshot', function () {
    $environment = Environment::factory()->create();

    $service = Service::factory()->create([
        'workspace_id' => $environment->workspace_id,
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);

    $service->envVars()->create(['key' => 'NEW_VAR', 'value' => 'new']);

    Deployment::factory()->create([
        'environment_id' => $environment->id,
        'status' => DeploymentStatus::Deployed,
        'config' => new Config(services: [
            new ServiceConfig(name: 'web', env: ['OLD_VAR' => 'old']),
        ]),
    ]);

    $response = $this->getJson("/api/v1/services/{$service->id}?include[]=committed_config");

    $response->assertOk()
        ->assertJsonPath('config.env.NEW_VAR', 'new')
        ->assertJsonPath('committed_config.env.OLD_VAR', 'old');
});

it('rejects invalid include values', function () {
    $service = Service::factory()->create();

    $response = $this->getJson("/api/v1/services/{$service->id}?include[]=bogus");

    $response->assertUnprocessable();
});

it('lists services for an environment', function () {
    $environment = Environment::factory()->create();
    Service::factory()->count(3)->create([
        'workspace_id' => $environment->workspace_id,
        'environment_id' => $environment->id,
    ]);

    $response = $this->getJson("/api/v1/environments/{$environment->id}/services");

    $response->assertOk()
        ->assertJsonCount(3);
});

it('creates service via store endpoint', function () {
    $environment = Environment::factory()->create();
    $serviceId = fake()->uuid();

    $response = $this->postJson("/api/v1/environments/{$environment->id}/services", [
        'id' => $serviceId,
        'environment_id' => $environment->id,
        'name' => 'web',
    ]);

    $response->assertSuccessful();
    expect(Service::find($serviceId))->not->toBeNull();
});

it('deletes service with canvas node cleanup', function () {
    $service = Service::factory()->create();
    $canvasNode = \App\Models\CanvasNode::factory()->forService($service)->create();

    $response = $this->deleteJson("/api/v1/services/{$service->id}");

    $response->assertStatus(204);
    expect(Service::find($service->id))->toBeNull()
        ->and(\App\Models\CanvasNode::find($canvasNode->id))->toBeNull();
});
