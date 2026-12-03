<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Steps\FormatDateStep;
use Dashworthy\Loom\Steps\IfBlankSourceStep;
use Dashworthy\Loom\Steps\IfBlankTextStep;
use Dashworthy\Loom\Steps\LowerStep;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\TrimStep;
use Dashworthy\Loom\Steps\UpperStep;
use InvalidArgumentException;

/**
 * The steps a stored pattern may name, by type. Built from config('loom.steps').
 */
final readonly class StepRegistry
{
    /**
     * @var list<class-string<Step>>
     */
    public const array BUILT_IN = [
        IfBlankSourceStep::class,
        IfBlankTextStep::class,
        TrimStep::class,
        UpperStep::class,
        LowerStep::class,
        ParseDateStep::class,
        FormatDateStep::class,
        MapStep::class,
    ];

    /**
     * @var array<string, class-string<Step>>
     */
    private array $classes;

    /**
     * @param list<mixed> $classes step class names
     *
     * @throws InvalidArgumentException when an entry isn't a Step, or two classes claim the same type
     */
    public function __construct(array $classes)
    {
        $byType = [];

        foreach ($classes as $class) {
            if (!is_string($class) || !is_a($class, Step::class, true)) {
                throw new InvalidArgumentException(sprintf('%s is not a %s', is_string($class) ? $class : get_debug_type($class), Step::class));
            }

            $type     = $class::type();
            $existing = $byType[$type] ?? $class;

            if ($existing !== $class) {
                throw new InvalidArgumentException(sprintf('Step type "%s" is claimed by both %s and %s', $type, $existing, $class));
            }

            $byType[$type] = $class;
        }

        $this->classes = $byType;
    }

    public function has(string $type): bool
    {
        return isset($this->classes[$type]);
    }

    /**
     * @throws InvalidArgumentException when no registered step has this type
     *
     * @return class-string<Step>
     */
    public function class(string $type): string
    {
        return $this->classes[$type] ?? throw new InvalidArgumentException(sprintf('Unknown step type "%s"', $type));
    }

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return array_keys($this->classes);
    }
}
