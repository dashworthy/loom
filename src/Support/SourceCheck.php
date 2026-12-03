<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Support;

use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\RequiredKeys;
use Dashworthy\ColumnMapping\SourceProblem;
use Dashworthy\ColumnMapping\SourceProblemReason;
use Dashworthy\ColumnMapping\Steps\IfBlankSourceStep;
use Dashworthy\ColumnMapping\Steps\IfBlankTextStep;
use Dashworthy\ColumnMapping\Steps\Step;

/**
 * @internal
 */
final readonly class SourceCheck
{
    /**
     * @var array<string, true>
     */
    private array $available;

    /**
     * @param list<string> $availableSourceKeys
     */
    public function __construct(private Recipe $recipe, array $availableSourceKeys)
    {
        $this->available = array_fill_keys($availableSourceKeys, true);
    }

    /**
     * @return list<SourceProblem>
     */
    public function problems(RequiredKeys $required): array
    {
        $problems = [];
        $fields   = [];

        foreach ($this->recipe->fields as $field) {
            $fields[$field->targetKey] = $field;

            foreach ($this->missingWithoutFallback($field) as $sourceKey) {
                $problems[] = new SourceProblem($field->targetKey, $sourceKey, SourceProblemReason::Missing);
            }
        }

        foreach ($required->keys as $key) {
            $field = $fields[$key] ?? null;

            if (!$field instanceof FieldRecipe) {
                $problems[] = new SourceProblem($key, null, SourceProblemReason::Unmapped);
            } elseif (!$this->canProduceValue($field)) {
                $problems[] = new SourceProblem($key, null, SourceProblemReason::NoValue);
            }
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private function missingWithoutFallback(FieldRecipe $field): array
    {
        if ($this->hasWorkingFallback($field->steps)) {
            return [];
        }

        $sources = [];

        foreach ($field->pieces as $piece) {
            if ($piece instanceof SourcePiece && !$this->hasWorkingFallback($piece->steps)) {
                $sources = [...$sources, $piece->sourceKey, ...$this->ifBlankSources($piece->steps)];
            }
        }

        $sources = [...$sources, ...$this->ifBlankSources($field->steps)];

        return array_values(array_unique(array_filter($sources, fn(string $source): bool => !isset($this->available[$source]))));
    }

    /**
     * A separator or label beside a missing column is not a value.
     */
    private function canProduceValue(FieldRecipe $field): bool
    {
        foreach ($this->referencedSources($field) as $source) {
            if (isset($this->available[$source])) {
                return true;
            }
        }

        foreach ($this->allSteps($field) as $step) {
            if ($step instanceof IfBlankTextStep) {
                return true;
            }
        }

        foreach ($field->pieces as $index => $piece) {
            $droppable = $field->dropTextNextToBlank && $this->isNextToSourcePiece($field, $index);

            if ($piece instanceof TextPiece && Text::trim($piece->text) !== '' && !$droppable) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<Step> $steps
     */
    private function hasWorkingFallback(array $steps): bool
    {
        return array_any($steps, fn(Step $step): bool => $step instanceof IfBlankTextStep || ($step instanceof IfBlankSourceStep && isset($this->available[$step->sourceKey])));
    }

    /**
     * @param list<Step> $steps
     *
     * @return list<string>
     */
    private function ifBlankSources(array $steps): array
    {
        $sources = [];

        foreach ($steps as $step) {
            if ($step instanceof IfBlankSourceStep) {
                $sources[] = $step->sourceKey;
            }
        }

        return $sources;
    }

    /**
     * @return list<string>
     */
    private function referencedSources(FieldRecipe $field): array
    {
        $sources = [];

        foreach ($field->pieces as $piece) {
            if ($piece instanceof SourcePiece) {
                $sources[] = $piece->sourceKey;
            }
        }

        return [...$sources, ...$this->ifBlankSources($this->allSteps($field))];
    }

    /**
     * @return list<Step>
     */
    private function allSteps(FieldRecipe $field): array
    {
        $steps = [];

        foreach ($field->pieces as $piece) {
            if ($piece instanceof SourcePiece) {
                $steps = [...$steps, ...$piece->steps];
            }
        }

        return [...$steps, ...$field->steps];
    }

    private function isNextToSourcePiece(FieldRecipe $field, int $index): bool
    {
        return ($field->pieces[$index - 1] ?? null) instanceof SourcePiece
            || ($field->pieces[$index + 1] ?? null) instanceof SourcePiece;
    }
}
