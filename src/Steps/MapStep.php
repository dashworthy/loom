<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Steps;

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Value;
use Illuminate\Support\Str;

final readonly class MapStep implements Step
{
    /**
     * @var array<string, string> normalised from-value → to-value, first pair wins
     */
    private array $lookup;

    /**
     * @param list<MapPair> $pairs
     */
    public function __construct(public array $pairs, public Unmatched $unmatched)
    {
        $this->lookup = collect($pairs)
            ->unique(fn(MapPair $pair): string => self::normalise($pair->from))
            ->mapWithKeys(fn(MapPair $pair): array => [self::normalise($pair->from) => $pair->to])
            ->all();
    }

    public static function normalise(string $value): string
    {
        return mb_strtolower(Str::trim($value));
    }

    public function type(): StepType
    {
        return StepType::Map;
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $to = $this->lookup[self::normalise($value->asText())] ?? null;

        if ($to !== null) {
            return new Value($to);
        }

        return match ($this->unmatched) {
            Unmatched::Keep  => $value,
            Unmatched::Blank => new Value(null),
            Unmatched::Fail  => throw new StepFailed(sprintf('"%s" isn\'t in the list', $value->asText()), $value->cell),
        };
    }
}
