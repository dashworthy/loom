<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping;

/**
 * @phpstan-import-type Cell from Row
 */
final readonly class MappedRow
{
    /**
     * @param array<string, Cell>       $values every target key in the recipe, in recipe order
     * @param array<string, FieldError> $errors keyed by target key
     */
    public function __construct(public array $values, public array $errors) {}

    public function failed(): bool
    {
        return $this->errors !== [];
    }
}
