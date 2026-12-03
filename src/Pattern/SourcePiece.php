<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Check;
use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Contracts\Piece;
use Dashworthy\Loom\Contracts\Transform;

/**
 * A piece read from the row. Its own transforms, conversions and checks run on its value, in that order, before the
 * column joins its pieces.
 */
final readonly class SourcePiece implements Piece
{
    /**
     * @param list<Transform>  $transforms
     * @param list<Conversion> $conversions
     * @param list<Check>      $checks
     */
    public function __construct(
        public string $sourceKey,
        public array $transforms = [],
        public array $conversions = [],
        public array $checks = [],
    ) {}
}
