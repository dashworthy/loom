<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Recipe;

final readonly class TextPiece implements Piece
{
    public function __construct(public string $text) {}
}
