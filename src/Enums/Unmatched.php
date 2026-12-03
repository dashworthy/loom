<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Enums;

enum Unmatched: string
{
    case Keep  = 'keep';
    case Blank = 'blank';
    case Fail  = 'fail';
}
