<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Rules\NonEmptyText;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;

/**
 * Plain find and replace. Never a regular expression: patterns people build themselves are easy to get wrong and can
 * hang on catastrophic backtracking. Replacing with nothing removes every match.
 */
final readonly class ReplaceStep implements Transform
{
    public function __construct(public string $find, public string $with = '', public bool $ignoreCase = false) {}

    public static function type(): string
    {
        return 'replace';
    }

    public static function rules(): array
    {
        $text = Limits::get('max_text_length');

        return [
            'find'        => [new NonEmptyText($text)],
            'with'        => ['sometimes', 'present', 'string', "max:{$text}"],
            'ignore_case' => ['sometimes', 'boolean'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            find: Settings::string($settings, 'find'),
            with: Settings::string($settings, 'with', ''),
            ignoreCase: Settings::bool($settings, 'ignore_case', false),
        );
    }

    public function settings(): array
    {
        return ['find' => $this->find, 'with' => $this->with, 'ignore_case' => $this->ignoreCase];
    }

    public function transform(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $text = $this->ignoreCase
            ? str_ireplace($this->find, $this->with, $value->asText())
            : str_replace($this->find, $this->with, $value->asText());

        return new Value($text === '' ? null : $text);
    }
}
