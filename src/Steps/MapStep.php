<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\FieldErrorCode;
use Dashworthy\Loom\Enums\StepType;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Exceptions\StepFailed;
use Illuminate\Support\Str;

final readonly class MapStep implements Step
{
    /**
     * @var array<string, string> normalised from-value → to-value, first pair wins
     */
    private array $lookup;

    /**
     * @param array<array-key, string> $pairs from-value → to-value, e.g. ['Active' => 'A']
     */
    public function __construct(public array $pairs, public Unmatched $unmatched)
    {
        $this->lookup = collect($pairs)
            ->reverse()
            ->mapWithKeys(fn(string $to, int|string $from): array => [self::normalise((string)$from) => $to])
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
            Unmatched::Fail  => throw new StepFailed(FieldErrorCode::NotInList, ['input' => $value->asText()], $value->cell),
        };
    }
}
