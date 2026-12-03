<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Data;

/**
 * @phpstan-import-type Cell from Row
 */
final readonly class MappedRow
{
    /**
     * @param array<string, Cell>       $values every target key in the pattern, in pattern order
     * @param array<string, FieldError> $errors keyed by target key
     */
    public function __construct(public array $values, public array $errors) {}

    public function failed(): bool
    {
        return $this->errors !== [];
    }
}
