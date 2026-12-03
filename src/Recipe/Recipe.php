<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Recipe;

final readonly class Recipe
{
    /**
     * @param list<FieldRecipe> $fields in output order
     */
    public function __construct(public array $fields) {}
}
