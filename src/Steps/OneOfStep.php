<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;
use Illuminate\Support\Str;

/**
 * Fails unless the value is one of a list, e.g. the codes a map should have produced. A blank value passes, so use
 * require for that.
 */
final readonly class OneOfStep implements Step
{
    /**
     * @param list<string> $values
     */
    public function __construct(public array $values, public bool $ignoreCase = false) {}

    public static function type(): string
    {
        return 'one_of';
    }

    public static function rules(): array
    {
        return [
            'values'      => ['required', 'array', 'max:' . Limits::get('max_map_pairs')],
            'values.*'    => ['required', 'string', 'max:' . Limits::get('max_text_length')],
            'ignore_case' => ['sometimes', 'boolean'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            values: array_map(fn(mixed $value): string => is_scalar($value) ? (string)$value : '', Settings::list($settings, 'values')),
            ignoreCase: Settings::bool($settings, 'ignore_case', false),
        );
    }

    public function settings(): array
    {
        return ['values' => $this->values, 'ignore_case' => $this->ignoreCase];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $text  = $value->asText();
        $found = $this->ignoreCase
            ? in_array(mb_strtolower(Str::trim($text)), array_map(fn(string $allowed): string => mb_strtolower(Str::trim($allowed)), $this->values), true)
            : in_array($text, $this->values, true);

        if (!$found) {
            throw new StepFailed(messageKey: 'loom::errors.not_in_list', parameters: ['input' => $text], input: $value->cell);
        }

        return $value;
    }
}
