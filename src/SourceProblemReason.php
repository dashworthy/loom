<?php

declare(strict_types=1);

namespace Dashworthy\Loom;

enum SourceProblemReason: string
{
    case Missing  = 'missing';
    case NoValue  = 'no_value';
    case Unmapped = 'unmapped';
}
