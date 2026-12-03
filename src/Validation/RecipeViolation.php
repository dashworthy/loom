<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Validation;

final readonly class RecipeViolation
{
    /**
     * @param string $path dotted, in the stored recipe's snake_case keys, e.g. fields.0.pieces.1.source_key
     */
    public function __construct(
        public string $path,
        public RecipeViolationCode $code,
        public string $message,
    ) {}
}
