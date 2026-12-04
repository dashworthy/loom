<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Piece;
use Dashworthy\Loom\Contracts\Step;

final readonly class SourcePiece implements Piece
{
    /**
     * @param list<Step> $flow
     */
    public function __construct(public string $sourceKey, public array $flow = []) {}
}
