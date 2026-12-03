<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Support\Settings;
use Illuminate\Validation\Rule;

/**
 * Pads text to a length, e.g. 42 → "00042", putting back the leading zeros a spreadsheet stripped from an ID.
 */
final readonly class PadStep implements Transform
{
    public function __construct(public int $length, public string $with = '0', public string $side = 'left') {}

    public static function type(): string
    {
        return 'pad';
    }

    public static function rules(): array
    {
        return [
            'length' => ['required', 'integer', 'min:1', 'max:255'],
            'with'   => ['sometimes', 'string', 'size:1'],
            'side'   => ['sometimes', Rule::in(['left', 'right'])],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            length: Settings::int($settings, 'length'),
            with: Settings::string($settings, 'with', '0'),
            side: Settings::string($settings, 'side', 'left') === 'right' ? 'right' : 'left',
        );
    }

    public function settings(): array
    {
        return ['length' => $this->length, 'with' => $this->with, 'side' => $this->side];
    }

    public function transform(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        return new Value(mb_str_pad($value->asText(), $this->length, $this->with, $this->side === 'right' ? STR_PAD_RIGHT : STR_PAD_LEFT));
    }
}
