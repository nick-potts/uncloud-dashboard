<?php

namespace App\Data\Service;

use App\Enums\FieldCategory;
use App\Enums\FieldType;
use Spatie\LaravelData\Data;

class FieldDefinition extends Data
{
    public function __construct(
        public string $field,
        public string $label,
        public FieldType $type,
        public FieldCategory $category,
        public bool $required = false,
        public ?string $description = null,
        public mixed $value = null,
        public mixed $baseline = null,
        public bool $changed = false,
    ) {}

    public function withValues(mixed $value, mixed $baseline): self
    {
        return new self(
            field: $this->field,
            label: $this->label,
            type: $this->type,
            category: $this->category,
            required: $this->required,
            description: $this->description,
            value: $value,
            baseline: $baseline,
            changed: $this->hasChanged($value, $baseline),
        );
    }

    private function hasChanged(mixed $value, mixed $baseline): bool
    {
        if ($value === $baseline) {
            return false;
        }

        if (is_array($value) && is_array($baseline)) {
            return $value !== $baseline;
        }

        return $value != $baseline;
    }
}
