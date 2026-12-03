<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

final readonly class TextPiece implements Piece
{
    public function __construct(public string $text) {}
}
