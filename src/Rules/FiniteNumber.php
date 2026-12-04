<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class FiniteNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_numeric($value) && !is_finite((float)$value)) {
            $fail('This must be a finite number.');
        }
    }
}
