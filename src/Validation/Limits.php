<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Validation;

final readonly class Limits
{
    public function __construct(
        public int $maxFields = 200,
        public int $maxPieces = 10,
        public int $maxPieceSteps = 4,
        public int $maxFieldSteps = 6,
        public int $maxMapPairs = 200,
        public int $maxTextLength = 255,
    ) {}
}
