<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Enums;

use Dashworthy\Loom\Contracts\Check;
use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Contracts\Transform;

/**
 * The three kinds of step. Each value is the key its list has in a stored pattern and in config/loom.php, and the
 * kinds always run in this order: transforms, then conversions, then checks.
 */
enum StepKind: string
{
    case Transform  = 'transforms';
    case Conversion = 'conversions';
    case Check      = 'checks';

    /**
     * @return class-string<Transform|Conversion|Check>
     */
    public function contract(): string
    {
        return match ($this) {
            self::Transform  => Transform::class,
            self::Conversion => Conversion::class,
            self::Check      => Check::class,
        };
    }
}
