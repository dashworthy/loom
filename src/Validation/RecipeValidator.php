<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Validation;

use Dashworthy\ColumnMapping\Fields\FieldDefinition;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Steps\StepType;

/**
 * The one place a recipe's targets, limits and step settings are checked.
 */
final readonly class RecipeValidator
{
    public function __construct(private Limits $limits = new Limits) {}

    /**
     * @param list<FieldDefinition> $targets            the catalogue the recipe maps to
     * @param bool                  $requireAllRequired Active mappings: every required field mapped, no empty maps
     * @param ?list<StepType>       $allowedStepTypes   null allows every step type
     *
     * @return list<RecipeViolation>
     */
    public function validate(Recipe $recipe, array $targets, bool $requireAllRequired, ?array $allowedStepTypes = null): array
    {
        return new RecipeValidation($this->limits, $targets, $requireAllRequired, $allowedStepTypes)->of($recipe);
    }
}
