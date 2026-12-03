<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

final readonly class Pattern
{
    /**
     * @param list<ColumnPattern> $fields in output order
     */
    public function __construct(public array $fields) {}
}
