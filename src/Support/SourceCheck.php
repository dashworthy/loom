<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Support;

use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\SourceProblem;
use Dashworthy\ColumnMapping\SourceProblemReason;
use Dashworthy\ColumnMapping\Steps\IfBlankSourceStep;
use Dashworthy\ColumnMapping\Steps\IfBlankTextStep;
use Dashworthy\ColumnMapping\Steps\Step;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * @internal
 */
final readonly class SourceCheck
{
    /**
     * @var array<string, int>
     */
    private array $available;

    /**
     * @param list<string> $availableSourceKeys
     */
    public function __construct(private Recipe $recipe, array $availableSourceKeys)
    {
        $this->available = array_flip($availableSourceKeys);
    }

    /**
     * @param list<string> $requiredKeys
     *
     * @return list<SourceProblem>
     */
    public function problems(array $requiredKeys): array
    {
        $fields = collect($this->recipe->fields)->keyBy(fn(FieldRecipe $field): string => $field->targetKey);

        $missing = $fields->flatMap(fn(FieldRecipe $field): Collection => $this->missingWithoutFallback($field)
            ->map(fn(string $source): SourceProblem => new SourceProblem($field->targetKey, $source, SourceProblemReason::Missing)));

        $required = collect($requiredKeys)
            ->map(function(string $key) use ($fields): ?SourceProblem {
                $field = $fields->get($key);

                return match (true) {
                    !$field instanceof FieldRecipe     => new SourceProblem($key, null, SourceProblemReason::Unmapped),
                    !$this->canProduceValue($field)    => new SourceProblem($key, null, SourceProblemReason::NoValue),
                    default                            => null,
                };
            })
            ->filter();

        return array_values($missing->concat($required)->all());
    }

    /**
     * @return Collection<int, string>
     */
    private function missingWithoutFallback(FieldRecipe $field): Collection
    {
        if ($this->hasWorkingFallback($field->steps)) {
            /** @var Collection<int, string> $none */
            $none = new Collection;

            return $none;
        }

        return self::sourcePieces($field)
            ->reject(fn(SourcePiece $piece): bool => $this->hasWorkingFallback($piece->steps))
            ->flatMap(fn(SourcePiece $piece): Collection => self::ifBlankSources($piece->steps)->prepend($piece->sourceKey))
            ->concat(self::ifBlankSources($field->steps))
            ->reject(fn(string $source): bool => isset($this->available[$source]))
            ->unique()
            ->values();
    }

    /**
     * A separator or label beside a missing column is not a value.
     */
    private function canProduceValue(FieldRecipe $field): bool
    {
        return self::referencedSources($field)->contains(fn(string $source): bool => isset($this->available[$source]))
            || self::allSteps($field)->contains(fn(Step $step): bool => $step instanceof IfBlankTextStep)
            || collect($field->pieces)->contains(fn(SourcePiece|TextPiece $piece, int $index): bool => $piece instanceof TextPiece
                && Str::trim($piece->text) !== ''
                && !($field->dropTextNextToBlank && self::isNextToSourcePiece($field, $index)));
    }

    /**
     * @param list<Step> $steps
     */
    private function hasWorkingFallback(array $steps): bool
    {
        return collect($steps)->contains(fn(Step $step): bool => $step instanceof IfBlankTextStep
            || ($step instanceof IfBlankSourceStep && isset($this->available[$step->sourceKey])));
    }

    /**
     * @return Collection<int, SourcePiece>
     */
    private static function sourcePieces(FieldRecipe $field): Collection
    {
        return collect($field->pieces)->whereInstanceOf(SourcePiece::class)->values();
    }

    /**
     * @param array<int, Step> $steps
     *
     * @return Collection<int, string>
     */
    private static function ifBlankSources(array $steps): Collection
    {
        return collect($steps)
            ->whereInstanceOf(IfBlankSourceStep::class)
            ->map(fn(IfBlankSourceStep $step): string => $step->sourceKey)
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    private static function referencedSources(FieldRecipe $field): Collection
    {
        return self::sourcePieces($field)
            ->map(fn(SourcePiece $piece): string => $piece->sourceKey)
            ->concat(self::ifBlankSources(self::allSteps($field)->all()));
    }

    /**
     * @return Collection<int, Step>
     */
    private static function allSteps(FieldRecipe $field): Collection
    {
        return self::sourcePieces($field)
            ->flatMap(fn(SourcePiece $piece): array => $piece->steps)
            ->concat($field->steps)
            ->values();
    }

    private static function isNextToSourcePiece(FieldRecipe $field, int $index): bool
    {
        return ($field->pieces[$index - 1] ?? null) instanceof SourcePiece
            || ($field->pieces[$index + 1] ?? null) instanceof SourcePiece;
    }
}
