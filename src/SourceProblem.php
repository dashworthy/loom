<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping;

final readonly class SourceProblem
{
    public function __construct(
        public string $targetKey,
        public ?string $sourceKey,
        public SourceProblemReason $reason,
    ) {}
}
