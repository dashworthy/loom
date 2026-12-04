<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Support\ValueList;

/**
 * Turns placeholder values such as N/A, -, TBD or 0000-00-00 into blank, so the steps after it see a real blank.
 * Compares ignoring case and surrounding whitespace; a number or date is compared as its text, so 0 can be listed.
 * Anything else passes through unchanged.
 */
final readonly class BlankIfStep implements Step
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
    public function __construct(public array $values)
    {
        $this->set = ValueList::set($values);
    }

    public static function type(): string
    {
        return 'blank_if';
    }

    public static function rules(): array
    {
        return ValueList::rules();
    }

    public static function fromSettings(array $settings): static
    {
        return new self(values: ValueList::fromSettings($settings));
    }

    public function settings(): array
    {
        return ['values' => $this->values];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        return ValueList::inSet($this->set, $value->asText()) ? new Value(null) : $value;
    }
}
