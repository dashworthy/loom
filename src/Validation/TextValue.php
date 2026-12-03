<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Text a recipe joins as-is: a lone space is a real separator, empty text is not. Implicit, because Laravel skips
 * ordinary rules for text that trims to nothing.
 */
final class TextValue implements ValidationRule
{
    public bool $implicit = true;

    public function __construct(private readonly int $maxLength) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || $value === '') {
            $fail('This needs some text.');
        } elseif (mb_strlen($value) > $this->maxLength) {
            $fail(sprintf('At most %d characters.', $this->maxLength));
        }
    }
}
