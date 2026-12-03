<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Fields;

/**
 * One field a recipe can map to: an importer's field, or a grid's column.
 */
final readonly class FieldDefinition
{
    public function __construct(
        public string $key,
        public string $label,
        public FieldType $type,
        public bool $required,
        public ?string $description = null,
    ) {}
}
