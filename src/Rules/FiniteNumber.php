<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails numeric text PHP reads as INF or NAN, such as "1e999", which Laravel's numeric rule lets through.
 */
final class FiniteNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_numeric($value) && !is_finite((float)$value)) {
            $fail('This must be a finite number.');
        }
    }
}
