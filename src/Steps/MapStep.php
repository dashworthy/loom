<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Closure;
use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;
use Dashworthy\Loom\Support\ValueList;

/**
 * Translates values through a list of pairs, ignoring case and surrounding whitespace. A value with no pair is left as
 * it was; to stop the row on one, add a one_of check.
 */
final readonly class MapStep implements Step
{
    /**
     * @var array<string, string> normalised from-value → to-value, first pair wins
     */
    private array $lookup;

    /**
     * @param array<array-key, string> $pairs from-value → to-value, e.g. ['Active' => 'A']
     */
    public function __construct(public array $pairs)
    {
        $this->lookup = collect($pairs)
            ->reverse()
            ->mapWithKeys(fn(string $to, int|string $from): array => [self::normalise((string)$from) => $to])
            ->all();
    }

    public static function normalise(string $value): string
    {
        return ValueList::normalise($value);
    }

    public static function type(): string
    {
        return 'map';
    }

    public static function rules(): array
    {
        $text = Limits::get('max_text_length');

        return [
            'pairs'        => ['present', 'array', 'max:' . Limits::get('max_map_pairs'), self::distinctFromValues()],
            'pairs.*.from' => ['required', 'string', "max:{$text}"],
            'pairs.*.to'   => ['required', 'string', "max:{$text}"],
        ];
    }

    /**
     * Stored pairs are [{from, to}, …]; the first pair wins for a repeated from-value.
     */
    public static function fromSettings(array $settings): static
    {
        $pairs = [];

        foreach (Settings::list($settings, 'pairs') as $pair) {
            $pair                                       = Settings::object($pair);
            $pairs[Settings::string($pair, 'from')] ??= Settings::string($pair, 'to');
        }

        return new self(pairs: $pairs);
    }

    public function settings(): array
    {
        return [
            'pairs' => collect($this->pairs)->map(fn(string $to, int|string $from): array => ['from' => (string)$from, 'to' => $to])->values()->all(),
        ];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $to = $this->lookup[self::normalise($value->asText())] ?? null;

        return $to === null ? $value : new Value($to);
    }

    /**
     * Compared the way transform() matches: ignoring case and surrounding whitespace, within this one map.
     */
    private static function distinctFromValues(): Closure
    {
        return function(string $attribute, mixed $pairs, Closure $fail): void {
            $from = collect(is_array($pairs) ? $pairs : [])
                ->pluck('from')
                ->filter(fn(mixed $value): bool => is_string($value))
                ->map(fn(string $value): string => self::normalise($value));

            if ($from->duplicates()->isNotEmpty()) {
                $fail('A map lists the same value more than once.');
            }
        };
    }
}
