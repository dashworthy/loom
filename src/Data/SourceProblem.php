<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Data;

use Dashworthy\Loom\Enums\SourceProblemReason;

final readonly class SourceProblem
{
    public function __construct(
        public string $targetKey,
        public ?string $sourceKey,
        public SourceProblemReason $reason,
    ) {}
}
