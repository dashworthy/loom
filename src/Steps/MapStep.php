<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Steps;

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Support\Text;
use Dashworthy\ColumnMapping\Value;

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
        $lookup = [];

        foreach ($pairs as $pair) {
            $lookup[self::normalise($pair->from)] ??= $pair->to;
        }

        $this->lookup = $lookup;
    }

    public static function normalise(string $value): string
    {
        return mb_strtolower(Text::trim($value));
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
