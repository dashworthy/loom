<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Step;

final readonly class ColumnPattern
{
    /**
     * @param list<SourcePiece|TextPiece> $pieces
     * @param list<Step>                  $flow
     */
    public function __construct(
        public string $targetKey,
        public array $pieces,
        public array $flow = [],
        public bool $dropTextNextToBlank = false,
        public ?string $label = null,
    ) {}
}
