<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\SourceProblem;
use Dashworthy\Loom\Enums\SourceProblemReason;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Steps\AddDaysStep;
use Dashworthy\Loom\Steps\IfBlankSourceStep;
use Dashworthy\Loom\Steps\IfBlankTextStep;
use Dashworthy\Loom\Steps\IfBoolStep;
use Dashworthy\Loom\Steps\RequireIfStep;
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
    public function __construct(private Pattern $pattern, array $availableSourceKeys)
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
        $fields = collect($this->pattern->fields)->keyBy(fn(ColumnPattern $field): string => $field->targetKey);

        $missing = $fields->flatMap(fn(ColumnPattern $field): Collection => $this->missingWithoutFallback($field)
            ->map(fn(string $source): SourceProblem => new SourceProblem($field->targetKey, $source, SourceProblemReason::Missing)));

        $required = collect($requiredKeys)
            ->map(function(string $key) use ($fields): ?SourceProblem {
                $field = $fields->get($key);

                return match (true) {
                    !$field instanceof ColumnPattern     => new SourceProblem($key, null, SourceProblemReason::Unmapped),
                    !$this->canProduceValue($field)      => new SourceProblem($key, null, SourceProblemReason::NoValue),
                    default                              => null,
                };
            })
            ->filter();

        return array_values($missing->concat($required)->all());
    }

    /**
     * The value columns no fallback covers, then every condition or offset column, which no fallback stands in for.
     *
     * @return Collection<int, string>
     */
    private function missingWithoutFallback(ColumnPattern $field): Collection
    {
        /** @var Collection<int, string> $values */
        $values = $this->hasWorkingFallback($field->flow) ? new Collection : $this->sourcePieces($field)
            ->reject(fn(SourcePiece $piece): bool => $this->hasWorkingFallback($piece->flow))
            ->flatMap(fn(SourcePiece $piece): Collection => $this->valueSources($piece->flow)->prepend($piece->sourceKey))
            ->concat($this->valueSources($field->flow));

        return $values
            ->concat($this->conditionSources($this->allSteps($field)->all()))
            ->reject(fn(string $source): bool => isset($this->available[$source]))
            ->unique()
            ->values();
    }

    /**
     * A separator or label beside a missing column is not a value.
     */
    private function canProduceValue(ColumnPattern $field): bool
    {
        return $this->referencedSources($field)->contains(fn(string $source): bool => isset($this->available[$source]))
            || $this->allSteps($field)->contains(fn(Step $step): bool => $step instanceof IfBlankTextStep)
            || collect($field->pieces)->contains(fn(SourcePiece|TextPiece $piece, int $index): bool => $piece instanceof TextPiece
                && Str::trim($piece->text) !== ''
                && (!$field->dropTextNextToBlank || !$this->isNextToSourcePiece($field, $index)));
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
    private function sourcePieces(ColumnPattern $field): Collection
    {
        return collect($field->pieces)->whereInstanceOf(SourcePiece::class)->values();
    }

    /**
     * The columns steps read a value from: if_blank_source's.
     *
     * @param array<int, Step> $steps
     *
     * @return Collection<int, string>
     */
    private function valueSources(array $steps): Collection
    {
        return collect($steps)
            ->flatMap(fn(Step $step): array => $step instanceof IfBlankSourceStep ? [$step->sourceKey] : [])
            ->values();
    }

    /**
     * The columns steps read only to decide what to do: require_if's condition, if_bool's yes or no, add_days' offset.
     * They never give the field its value.
     *
     * @param array<int, Step> $steps
     *
     * @return Collection<int, string>
     */
    private function conditionSources(array $steps): Collection
    {
        return collect($steps)
            ->flatMap(fn(Step $step): array => match (true) {
                $step instanceof RequireIfStep                             => [$step->sourceKey],
                $step instanceof IfBoolStep && $step->sourceKey !== null   => [$step->sourceKey],
                $step instanceof AddDaysStep && $step->sourceKey !== null  => [$step->sourceKey],
                default                                                    => [],
            })
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    private function referencedSources(ColumnPattern $field): Collection
    {
        return $this->sourcePieces($field)
            ->map(fn(SourcePiece $piece): string => $piece->sourceKey)
            ->concat($this->valueSources($this->allSteps($field)->all()));
    }

    /**
     * @return Collection<int, Step>
     */
    private function allSteps(ColumnPattern $field): Collection
    {
        return $this->sourcePieces($field)
            ->flatMap(fn(SourcePiece $piece): array => $piece->flow)
            ->concat($field->flow)
            ->values();
    }

    private function isNextToSourcePiece(ColumnPattern $field, int $index): bool
    {
        return ($field->pieces[$index - 1] ?? null) instanceof SourcePiece
            || ($field->pieces[$index + 1] ?? null) instanceof SourcePiece;
    }
}
