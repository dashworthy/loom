<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Settings;
use Dashworthy\Loom\Support\ValueList;

/**
 * Fails unless the value is one of a list, e.g. the codes a map should have produced. A blank value passes, so use
 * require for that.
 */
final readonly class OneOfStep implements Step
{
    /**
     * The values, normalised once for lookups.
     *
     * @var array<string, true>
     */
    private array $set;

    /**
     * @param list<string> $values
     */
    public function __construct(public array $values, public bool $ignoreCase = false)
    {
        $this->set = ValueList::set($values);
    }

    public static function type(): string
    {
        return 'one_of';
    }

    public static function rules(): array
    {
        return [
            ...ValueList::rules(distinct: false),
            'ignore_case' => ['sometimes', 'boolean'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            values: ValueList::fromSettings($settings),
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
            ? ValueList::inSet($this->set, $text)
            : in_array($text, $this->values, true);

        if (!$found) {
            throw new StepFailed(messageKey: 'loom::errors.not_in_list', parameters: ['input' => $text], input: $value->value);
        }

        return $value;
    }
}
