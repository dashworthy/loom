<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Fields;

/**
 * One field a pattern can map to: an importer's field, or a grid's column.
 */
final readonly class FieldDefinition
{
    public function __construct(
        public string $key,
        public string $label,
        public bool $required,
    ) {}
}
