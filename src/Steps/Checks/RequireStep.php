<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Checks;

use Dashworthy\Loom\Contracts\Check;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;

/**
 * Fails on a blank value.
 */
final readonly class RequireStep implements Check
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

    public function check(Value $value, Row $row): void
    {
        if ($value->isBlank()) {
            throw new StepFailed(messageKey: 'loom::errors.required', parameters: [], input: $value->cell);
        }
    }
}
