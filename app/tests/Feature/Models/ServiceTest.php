<?php

use App\Models\GitSource;
use App\Models\Image;
use App\Models\Service;
use App\Models\ServiceEndpointHttp;
use App\Models\Workspace;
use Illuminate\Support\Facades\Event;

it('morphs to image source as Image', function () {
    $workspace = Workspace::factory()->create();
    $image = Image::factory()->create(['workspace_id' => $workspace->id]);

    $service = Service::factory()->create([
        'workspace_id' => $workspace->id,
        'image_source_type' => Image::class,
        'image_source_id' => $image->id,
    ]);

    expect($service->imageSource)->toBeInstanceOf(Image::class)
        ->and($service->imageSource->id)->toBe($image->id);
});

it('morphs to image source as GitSource', function () {
    Event::fake();

    $workspace = Workspace::factory()->create();
    $gitSource = GitSource::factory()->create(['workspace_id' => $workspace->id]);

    $service = Service::factory()->create([
        'workspace_id' => $workspace->id,
        'image_source_type' => GitSource::class,
        'image_source_id' => $gitSource->id,
    ]);

    expect($service->imageSource)->toBeInstanceOf(GitSource::class)
        ->and($service->imageSource->id)->toBe($gitSource->id);
});

it('has many http endpoints', function () {
    $service = Service::factory()->create();

    ServiceEndpointHttp::factory()->count(2)->create([
        'service_id' => $service->id,
    ]);

    expect($service->httpEndpoints)->toHaveCount(2);
});

it('has env vars for runtime', function () {
    $service = Service::factory()->create();

    $service->envVars()->create([
        'key' => 'DATABASE_URL',
        'value' => 'postgres://localhost/db',
    ]);

    expect($service->envVars)->toHaveCount(1)
        ->and($service->envVars->first()->key)->toBe('DATABASE_URL');
});

it('resolves deployable image from Image', function () {
    $workspace = Workspace::factory()->create();
    $image = Image::factory()->create([
        'workspace_id' => $workspace->id,
        'registry' => 'ghcr.io',
        'repository' => 'myuser/myapp',
        'tag' => 'v1.0.0',
    ]);

    $service = Service::factory()->create([
        'workspace_id' => $workspace->id,
        'image_source_type' => Image::class,
        'image_source_id' => $image->id,
    ]);

    expect($service->getDeployableImage())->toBe('ghcr.io/myuser/myapp:v1.0.0');
});

it('returns null when no image source', function () {
    $service = Service::factory()->create([
        'image_source_type' => null,
        'image_source_id' => null,
    ]);

    expect($service->getDeployableImage())->toBeNull();
});

it('stores replicas count', function () {
    $service = Service::factory()->create(['replicas' => 3]);

    expect($service->replicas)->toBe(3);
});

it('stores labels as json', function () {
    $labels = ['app' => 'web', 'env' => 'production'];
    $service = Service::factory()->create(['labels' => $labels]);

    expect($service->labels)->toBe($labels);
});
