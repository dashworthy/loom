<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Recipe;

use Dashworthy\ColumnMapping\Steps\Step;

final readonly class FieldRecipe
{
    /**
     * @param list<SourcePiece|TextPiece> $pieces joined in order
     * @param list<Step>                  $steps  run on the joined value
     * @param ?string                     $label  the header an export writes for this field
     */
    public function __construct(
        public string $targetKey,
        public array $pieces,
        public array $steps = [],
        public bool $dropTextNextToBlank = false,
        public ?string $label = null,
    ) {}
}
