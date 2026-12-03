<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Conversions;

use Closure;
use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

final readonly class MapStep implements Conversion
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

    public static function type(): string
    {
        return 'map';
    }

    public static function rules(): array
    {
        $text = Limits::get('max_text_length');

        return [
            'unmatched'    => ['required', Rule::enum(Unmatched::class)],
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

        $unmatched = Settings::string($settings, 'unmatched');

        return new self(
            pairs: $pairs,
            unmatched: Unmatched::tryFrom($unmatched) ?? throw new InvalidArgumentException(sprintf('Unknown unmatched behaviour "%s"', $unmatched)),
        );
    }

    public function settings(): array
    {
        return [
            'unmatched' => $this->unmatched->value,
            'pairs'     => collect($this->pairs)->map(fn(string $to, int|string $from): array => ['from' => (string)$from, 'to' => $to])->values()->all(),
        ];
    }

    public function convert(Value $value, Row $row): Value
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
            Unmatched::Fail  => throw new StepFailed(messageKey: 'loom::errors.not_in_list', parameters: ['input' => $value->asText()], input: $value->cell),
        };
    }

    /**
     * Compared the way apply() matches: ignoring case and surrounding whitespace, within this one map.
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
