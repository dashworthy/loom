<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

final class NotBefore implements DataAwareRule, ValidationRule
{
    /**
     * @var array<array-key, mixed>
     */
    private array $data = [];

    /**
     * @param Closure(mixed, mixed): ?bool $inOrder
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
