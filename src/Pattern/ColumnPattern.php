<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Check;
use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Contracts\Transform;

/**
 * One output column: its pieces are joined, then its transforms, conversions and checks run, in that order.
 */
final readonly class ColumnPattern
{
    /**
     * @param list<SourcePiece|TextPiece> $pieces      joined in order
     * @param list<Transform>             $transforms  run first on the joined value
     * @param list<Conversion>            $conversions run after the transforms
     * @param list<Check>                 $checks      run last
     * @param ?string                     $label       the header an export writes for this column
     */
    public function __construct(
        public string $targetKey,
        public array $pieces,
        public array $transforms = [],
        public array $conversions = [],
        public array $checks = [],
        public bool $dropTextNextToBlank = false,
        public ?string $label = null,
    ) {}
}
