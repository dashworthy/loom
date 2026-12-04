<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class NonEmptyText implements ValidationRule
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
