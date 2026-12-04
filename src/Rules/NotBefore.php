<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * A setting that must not come before another setting of the same step, e.g. a max below its min. The other setting
 * is found beside this one, so the rule works on a step's own settings and inside a stored pattern alike.
 */
final class NotBefore implements DataAwareRule, ValidationRule
{
    /**
     * @var array<array-key, mixed>
     */
    private array $data = [];

    /**
     * @param string                       $other   the setting this one must not come before
     * @param Closure(mixed, mixed): ?bool $inOrder whether the other setting and this one are in order; null when that
     *                                              can't be told, which passes
     */
    public function __construct(private readonly string $other, private readonly Closure $inOrder) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $path  = str_contains($attribute, '.') ? Str::beforeLast($attribute, '.') . '.' . $this->other : $this->other;
        $other = Arr::get($this->data, $path);

        if (!in_array($other, [null, ''], true) && ($this->inOrder)($other, $value) === false) {
            $fail(sprintf('This must not come before %s.', $this->other));
        }
    }
}
