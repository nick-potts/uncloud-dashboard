<?php

namespace App\Sdk\Uncloud\Requests;

trait TransformsServiceResponse
{
    /**
     * Transform the API response to match Config structure.
     *
     * @param  array{services?: array<array{name: string, containers?: array, ports?: array}>}  $data
     * @return array{services: array}
     */
    private function transformResponse(array $data): array
    {
        $services = array_map(function (array $service) {
            $image = '';
            if (! empty($service['containers'])) {
                $image = $service['containers'][0]['image'] ?? '';
            }

            return [
                'name' => $service['name'],
                'image' => $image,
                'replicas' => count($service['containers'] ?? []),
                'ports' => $service['ports'] ?? [],
            ];
        }, $data['services'] ?? []);

        return ['services' => $services];
    }
}
