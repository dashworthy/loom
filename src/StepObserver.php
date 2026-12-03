<?php

declare(strict_types=1);

namespace Dashworthy\Loom;

use Dashworthy\Loom\Steps\Step;
use Dashworthy\Loom\Steps\StepFailed;

/**
 * Sees every step the mapper runs, for preview hints. $out is null when the step failed.
 */
interface StepObserver
{
    public function observed(string $targetKey, Step $step, Value $in, ?Value $out, ?StepFailed $failure): void;
}
