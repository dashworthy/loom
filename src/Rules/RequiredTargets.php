<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Every required target key has a column. Applied to a pattern's fields list; names each one that is missing.
 */
final readonly class RequiredTargets implements ValidationRule
{
    /**
     * @param list<string> $keys
     */
    public function __construct(private array $keys) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $mapped = collect(is_array($value) ? $value : [])->pluck('target_key');

        foreach ($this->keys as $key) {
            if (!$mapped->contains($key)) {
                $fail('loom::validation.required_target')->translate(['key' => $key]);
            }
        }
    }
}
