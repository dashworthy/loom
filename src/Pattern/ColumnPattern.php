<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Step;

/**
 * One output column: its pieces are joined, then its flow runs on the joined value, in the order given.
 */
final readonly class ColumnPattern
{
    /**
     * @param list<SourcePiece|TextPiece> $pieces joined in order
     * @param list<Step>                  $flow   run in order on the joined value
     * @param ?string                     $label  the header an export writes for this column
     */
    public function __construct(
        public string $targetKey,
        public array $pieces,
        public array $flow = [],
        public bool $dropTextNextToBlank = false,
        public ?string $label = null,
    ) {}
}
