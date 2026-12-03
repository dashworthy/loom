<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Steps;

use DateTimeImmutable;
use RuntimeException;

final class StepFailed extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string|int|float|bool|DateTimeImmutable|null $input,
    ) {
        parent::__construct($message);
    }
}
