<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Rules\NonEmptyText;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;
use Illuminate\Support\Str;

/**
 * Splits on a delimiter and keeps one part: "Smith, John" with "," and part 2 gives "John". Part 1 is the first; a
 * negative part counts from the end. A part that doesn't exist gives blank.
 */
final readonly class SplitTakeStep implements Transform
{
    public function __construct(public string $delimiter, public int $part, public bool $trim = true) {}

    public static function type(): string
    {
        return 'split_take';
    }

    public static function rules(): array
    {
        return [
            'delimiter' => [new NonEmptyText(Limits::get('max_text_length'))],
            'part'      => ['required', 'integer', 'not_in:0'],
            'trim'      => ['sometimes', 'boolean'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            delimiter: Settings::string($settings, 'delimiter'),
            part: Settings::int($settings, 'part'),
            trim: Settings::bool($settings, 'trim', true),
        );
    }

    public function settings(): array
    {
        return ['delimiter' => $this->delimiter, 'part' => $this->part, 'trim' => $this->trim];
    }

    public function transform(Value $value, Row $row): Value
    {
        if ($value->isBlank() || $this->delimiter === '') {
            return $value;
        }

        $parts = explode($this->delimiter, $value->asText());
        $part  = $parts[$this->part > 0 ? $this->part - 1 : count($parts) + $this->part] ?? null;
        $part  = $part !== null && $this->trim ? Str::trim($part) : $part;

        return new Value($part === '' ? null : $part);
    }
}
