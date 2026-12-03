<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Recipe;

use Dashworthy\ColumnMapping\Steps\Step;

final readonly class SourcePiece implements Piece
{
    /**
     * @param list<Step> $steps run on this piece's value before the join
     */
    public function __construct(public string $sourceKey, public array $steps = []) {}
}
