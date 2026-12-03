<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping;

final readonly class RequiredKeys
{
    /**
     * @param list<string> $keys
     */
    public function __construct(public array $keys) {}
}
