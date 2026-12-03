<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Piece;
use Dashworthy\Loom\Contracts\Step;

final readonly class SourcePiece implements Piece
{
    /**
     * @param list<Step> $steps run on this piece's value before the join
     */
    public function __construct(public string $sourceKey, public array $steps = []) {}
}
