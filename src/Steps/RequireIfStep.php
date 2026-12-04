<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;
use Dashworthy\Loom\Support\ValueList;

/**
 * Fails on a blank value when another column says one is needed: when that column isn't blank, or, with values set,
 * when it is one of them (ignoring case and surrounding whitespace). Otherwise the value passes through unchanged.
 */
final readonly class RequireIfStep implements Step
{
    /**
     * The values, normalised once for lookups.
     *
     * @var array<string, true>
     */
    private array $set;

    /**
     * @param ?list<string> $values
     */
    public function __construct(public string $sourceKey, public ?array $values = null)
    {
        $this->set = ValueList::set($values ?? []);
    }

    public static function type(): string
    {
        return 'require_if';
    }

    public static function rules(): array
    {
        return [
            'source_key' => ['required', 'string', 'max:' . Limits::get('max_text_length')],
            ...ValueList::rules(nullable: true),
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            sourceKey: Settings::string($settings, 'source_key'),
            values: Settings::has($settings, 'values') ? ValueList::fromSettings($settings) : null,
        );
    }

    public function settings(): array
    {
        return ['source_key' => $this->sourceKey, 'values' => $this->values];
    }

    public function apply(Value $value, Row $row): Value
    {
        if (!$value->isBlank()) {
            return $value;
        }

        $other = new Value($row->get($this->sourceKey));
        $holds = $this->values === null ? !$other->isBlank() : !$other->isBlank() && ValueList::inSet($this->set, $other->asText());

        if ($holds) {
            throw new StepFailed(messageKey: 'loom::errors.required_if', parameters: ['source' => $this->sourceKey, 'other' => $other->asText()], input: $value->value);
        }

        return $value;
    }
}
