<?php

namespace App\Actions;

use App\Models\Image;
use App\Models\Service;
use Illuminate\Support\Facades\DB;

readonly class UpdateServiceAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(Service $service, array $data): void
    {
        DB::transaction(function () use ($service, $data) {
            $attrs = array_intersect_key($data, array_flip(['replicas', 'labels']));
            if ($attrs) {
                $service->update($attrs);
            }

            if (array_key_exists('image', $data)) {
                $this->updateImage($service, $data['image']);
            }

            if (array_key_exists('env', $data)) {
                $this->syncEnvVars($service, $data['env']);
            }
        });
    }

    private function updateImage(Service $service, ?string $imageRef): void
    {
        if ($imageRef === null) {
            $service->update([
                'image_source_type' => null,
                'image_source_id' => null,
            ]);

            return;
        }

        $parsed = $this->parseImageRef($imageRef);

        $image = Image::query()->updateOrCreate(
            [
                'workspace_id' => $service->workspace_id,
                'registry' => $parsed['registry'],
                'repository' => $parsed['repository'],
            ],
            [
                'tag' => $parsed['tag'],
            ],
        );

        $service->update([
            'image_source_type' => Image::class,
            'image_source_id' => $image->id,
        ]);
    }

    /**
     * @return array{registry: string|null, repository: string, tag: string}
     */
    private function parseImageRef(string $ref): array
    {
        $tag = 'latest';

        if (str_contains($ref, ':')) {
            [$ref, $tag] = explode(':', $ref, 2);
        }

        $parts = explode('/', $ref);

        if (count($parts) >= 3) {
            $registry = array_shift($parts);
            $repository = implode('/', $parts);
        } elseif (count($parts) === 2 && str_contains($parts[0], '.')) {
            $registry = $parts[0];
            $repository = $parts[1];
        } else {
            $registry = null;
            $repository = $ref;
        }

        return [
            'registry' => $registry,
            'repository' => $repository,
            'tag' => $tag,
        ];
    }

    /**
     * @param  array<string, string|null>  $env
     */
    private function syncEnvVars(Service $service, array $env): void
    {
        $service->envVars()->delete();

        foreach ($env as $key => $value) {
            if ($value !== null) {
                $service->envVars()->create(['key' => $key, 'value' => $value]);
            }
        }
    }
}
