<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

final readonly class MapPair
{
    public function __construct(public string $from, public string $to) {}
}
