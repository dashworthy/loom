<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\SourceProblem;
use Dashworthy\Loom\Enums\SourceProblemReason;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Steps\Transforms\IfBlankSourceStep;
use Dashworthy\Loom\Steps\Transforms\IfBlankTextStep;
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
     * @return Collection<int, string>
     */
    private function missingWithoutFallback(ColumnPattern $field): Collection
    {
        if ($this->hasWorkingFallback($field->transforms)) {
            /** @var Collection<int, string> $none */
            $none = new Collection;

            return $none;
        }

        return $this->sourcePieces($field)
            ->reject(fn(SourcePiece $piece): bool => $this->hasWorkingFallback($piece->transforms))
            ->flatMap(fn(SourcePiece $piece): Collection => $this->ifBlankSources($piece->transforms)->prepend($piece->sourceKey))
            ->concat($this->ifBlankSources($field->transforms))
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
            || $this->allTransforms($field)->contains(fn(Transform $step): bool => $step instanceof IfBlankTextStep)
            || collect($field->pieces)->contains(fn(SourcePiece|TextPiece $piece, int $index): bool => $piece instanceof TextPiece
                && Str::trim($piece->text) !== ''
                && (!$field->dropTextNextToBlank || !$this->isNextToSourcePiece($field, $index)));
    }

    /**
     * @param list<Transform> $steps
     */
    private function hasWorkingFallback(array $steps): bool
    {
        return collect($steps)->contains(fn(Transform $step): bool => $step instanceof IfBlankTextStep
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
     * @param array<int, Transform> $steps
     *
     * @return Collection<int, string>
     */
    private function ifBlankSources(array $steps): Collection
    {
        return collect($steps)
            ->whereInstanceOf(IfBlankSourceStep::class)
            ->map(fn(IfBlankSourceStep $step): string => $step->sourceKey)
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    private function referencedSources(ColumnPattern $field): Collection
    {
        return $this->sourcePieces($field)
            ->map(fn(SourcePiece $piece): string => $piece->sourceKey)
            ->concat($this->ifBlankSources($this->allTransforms($field)->all()));
    }

    /**
     * @return Collection<int, Transform>
     */
    private function allTransforms(ColumnPattern $field): Collection
    {
        return $this->sourcePieces($field)
            ->flatMap(fn(SourcePiece $piece): array => $piece->transforms)
            ->concat($field->transforms)
            ->values();
    }

    private function isNextToSourcePiece(ColumnPattern $field, int $index): bool
    {
        return ($field->pieces[$index - 1] ?? null) instanceof SourcePiece
            || ($field->pieces[$index + 1] ?? null) instanceof SourcePiece;
    }
}
