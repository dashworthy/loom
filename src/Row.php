<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * One source row: a file's data row keyed by header, or a grid row keyed by column key.
 *
 * @phpstan-type Cell string|int|float|bool|DateTimeImmutable|null
 */
final readonly class Row
{
    /**
     * @var array<string, Cell>
     */
    public array $cells;

    /**
     * @param array<array-key, mixed> $cells
     *
     * @throws InvalidArgumentException when a cell is not a string, number, bool, date or null
     */
    public function __construct(array $cells)
    {
        $normalised = [];

        foreach ($cells as $key => $cell) {
            $normalised[(string)$key] = $this->normalise((string)$key, $cell);
        }

        $this->cells = $normalised;
    }

    public function get(string $sourceKey): string|int|float|bool|DateTimeImmutable|null
    {
        return $this->cells[$sourceKey] ?? null;
    }

    public function isBlank(): bool
    {
        return array_all($this->cells, fn(DateTimeImmutable|string|int|float|bool|null $cell): bool => $cell === null);
    }

    private function normalise(string $key, mixed $cell): string|int|float|bool|DateTimeImmutable|null
    {
        if ($cell === null || is_scalar($cell) || $cell instanceof DateTimeImmutable) {
            return $cell;
        }

        if ($cell instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($cell);
        }

        throw new InvalidArgumentException(sprintf(
            'Cell "%s" is %s; a cell must be a string, number, bool, date or null.',
            $key,
            get_debug_type($cell),
        ));
    }
}
