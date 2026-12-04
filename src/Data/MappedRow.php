<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Data;

/**
 * @phpstan-import-type SourceValue from Row
 */
final readonly class MappedRow
{
    /**
     * @param array<string, SourceValue> $values
     * @param array<string, FieldError>  $errors
     */
    public function __construct(public array $values, public array $errors) {}

    public function failed(): bool
    {
        return $this->errors !== [];
    }
}
