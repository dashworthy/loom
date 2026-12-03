<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A column's target key is one the app allows.
 */
final readonly class KnownTarget implements ValidationRule
{
    /**
     * @param list<string> $keys
     */
    public function __construct(private array $keys) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || !in_array($value, $this->keys, true)) {
            $fail('loom::validation.unknown_target')->translate(['key' => is_scalar($value) ? (string)$value : '']);
        }
    }
}
