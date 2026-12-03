<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping;

use Dashworthy\ColumnMapping\Steps\StepType;
use DateTimeImmutable;

/**
 * The message never names the field; the caller adds the field's label.
 */
final readonly class FieldError
{
    public function __construct(
        public string $targetKey,
        public StepType $stepType,
        public string $message,
        public string|int|float|bool|DateTimeImmutable|null $failedInput,
    ) {}
}
