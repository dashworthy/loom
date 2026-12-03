<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Piece;

final readonly class TextPiece implements Piece
{
    public function __construct(public string $text) {}
}
