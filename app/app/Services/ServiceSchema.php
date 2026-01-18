<?php

namespace App\Services;

use App\Data\Service\FieldDefinition;
use App\Data\Service\ServiceConfigSnapshot;
use App\Enums\FieldCategory;
use App\Enums\FieldType;

class ServiceSchema
{
    /**
     * @return FieldDefinition[]
     */
    public function getFields(): array
    {
        return [
            new FieldDefinition(
                field: 'image',
                label: 'Image',
                type: FieldType::String,
                category: FieldCategory::Source,
                description: 'Docker image (e.g., nginx:latest)',
            ),
            new FieldDefinition(
                field: 'replicas',
                label: 'Replicas',
                type: FieldType::Integer,
                category: FieldCategory::Scaling,
                required: true,
                description: 'Number of instances',
            ),
            new FieldDefinition(
                field: 'env',
                label: 'Environment Variables',
                type: FieldType::KeyValue,
                category: FieldCategory::Environment,
            ),
            new FieldDefinition(
                field: 'labels',
                label: 'Labels',
                type: FieldType::KeyValue,
                category: FieldCategory::Metadata,
            ),
            new FieldDefinition(
                field: 'httpEndpoints',
                label: 'HTTP Endpoints',
                type: FieldType::Collection,
                category: FieldCategory::Networking,
            ),
        ];
    }

    /**
     * @return array<string, FieldDefinition>
     */
    public function hydrate(ServiceConfigSnapshot $staged, ?ServiceConfigSnapshot $baseline): array
    {
        $result = [];

        foreach ($this->getFields() as $definition) {
            $value = $staged->{$definition->field};
            $baselineValue = $baseline?->{$definition->field};

            if ($definition->type === FieldType::KeyValue) {
                $this->flattenKeyValue($result, $definition, $value, $baselineValue);
            } elseif ($definition->type === FieldType::Collection) {
                $this->flattenCollection($result, $definition, $value, $baselineValue);
            } else {
                $result[$definition->field] = $definition->withValues($value, $baselineValue);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, FieldDefinition>  $result
     * @param  array<string, string>  $value
     * @param  array<string, string>|null  $baselineValue
     */
    private function flattenKeyValue(array &$result, FieldDefinition $definition, array $value, ?array $baselineValue): void
    {
        $allKeys = array_unique(array_merge(
            array_keys($value),
            array_keys($baselineValue ?? [])
        ));

        foreach ($allKeys as $key) {
            $fieldName = "{$definition->field}.{$key}";
            $result[$fieldName] = new FieldDefinition(
                field: $fieldName,
                label: $key,
                type: FieldType::String,
                category: $definition->category,
                value: $value[$key] ?? null,
                baseline: $baselineValue[$key] ?? null,
                changed: ($value[$key] ?? null) !== ($baselineValue[$key] ?? null),
            );
        }
    }

    /**
     * @param  array<string, FieldDefinition>  $result
     * @param  array<int, array<string, mixed>>  $value
     * @param  array<int, array<string, mixed>>|null  $baselineValue
     */
    private function flattenCollection(array &$result, FieldDefinition $definition, array $value, ?array $baselineValue): void
    {
        $maxCount = max(count($value), count($baselineValue ?? []));

        for ($i = 0; $i < $maxCount; $i++) {
            $item = $value[$i] ?? null;
            $baselineItem = $baselineValue[$i] ?? null;

            $allKeys = array_unique(array_merge(
                array_keys($item ?? []),
                array_keys($baselineItem ?? [])
            ));

            foreach ($allKeys as $key) {
                $fieldName = "{$definition->field}.{$i}.{$key}";
                $itemValue = $item[$key] ?? null;
                $itemBaseline = $baselineItem[$key] ?? null;

                $result[$fieldName] = new FieldDefinition(
                    field: $fieldName,
                    label: $key,
                    type: $this->inferType($itemValue ?? $itemBaseline),
                    category: $definition->category,
                    value: $itemValue,
                    baseline: $itemBaseline,
                    changed: $itemValue !== $itemBaseline,
                );
            }
        }
    }

    private function inferType(mixed $value): FieldType
    {
        return match (true) {
            is_int($value) => FieldType::Integer,
            default => FieldType::String,
        };
    }
}
