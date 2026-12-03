<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;

/**
 * Fails on a blank value; passes anything else through unchanged.
 */
final readonly class RequireStep implements Step
{
    public static function type(): string
    {
        return 'require';
    }

    public static function rules(): array
    {
        return [];
    }

    public static function fromSettings(array $settings): static
    {
        return new self;
    }

    public function settings(): array
    {
        return [];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            throw new StepFailed(messageKey: 'loom::errors.required', parameters: [], input: $value->cell);
        }

        return $value;
    }
}
