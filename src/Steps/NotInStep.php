<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\ValueList;

final readonly class NotInStep implements Step
{
    /**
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
        return 'not_in';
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

        if (ValueList::inSet($this->set, $value->asText())) {
            throw new StepFailed(messageKey: 'loom::errors.not_allowed', parameters: ['input' => $value->asText()], input: $value->value);
        }

        return $value;
    }
}
