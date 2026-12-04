<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Data;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * One source row: a file's data row keyed by header, or a grid row keyed by column key.
 *
 * @phpstan-type SourceValue string|int|float|bool|DateTimeImmutable|null
 */
final readonly class Row
{
    /**
     * @var array<string, SourceValue>
     */
    public array $values;

    /**
     * @param array<array-key, mixed> $values
     *
     * @throws InvalidArgumentException when a value is not a string, number, bool, date or null
     */
    public function __construct(array $values)
    {
        $normalised = [];

        foreach ($values as $key => $value) {
            $normalised[(string)$key] = $this->normalise((string)$key, $value);
        }

        $this->values = $normalised;
    }

    public function get(string $sourceKey): string|int|float|bool|DateTimeImmutable|null
    {
        return $this->values[$sourceKey] ?? null;
    }

    public function isBlank(): bool
    {
        return array_all($this->values, fn(DateTimeImmutable|string|int|float|bool|null $value): bool => $value === null);
    }

    private function normalise(string $key, mixed $value): string|int|float|bool|DateTimeImmutable|null
    {
        if ($value === null || is_scalar($value) || $value instanceof DateTimeImmutable) {
            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        throw new InvalidArgumentException(sprintf(
            'Column "%s" is %s; a value must be a string, number, bool, date or null.',
            $key,
            get_debug_type($value),
        ));
    }
}
