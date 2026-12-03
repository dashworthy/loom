<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Contracts;

use InvalidArgumentException;

/**
 * What every step has: a type, settings rules, and a way to load and save its settings, so the package can validate,
 * store and load steps it has never seen. A step is one of three kinds: a Transform, a Conversion or a Check.
 * Register the class in config('loom.steps').
 */
interface Step
{
    /**
     * The name a stored pattern uses for this step, e.g. 'trim'. Unique among the registered steps.
     */
    public static function type(): string;

    /**
     * Laravel validation rules for this step's settings, keyed relative to the step, e.g. ['times' => ['required']].
     *
     * @return array<string, mixed>
     */
    public static function rules(): array;

    /**
     * Builds the step from its stored settings, which have passed rules().
     *
     * @param array<array-key, mixed> $settings
     *
     * @throws InvalidArgumentException when a setting it needs is missing or invalid
     */
    public static function fromSettings(array $settings): static;

    /**
     * The settings to store, the inverse of fromSettings().
     *
     * @return array<string, mixed>
     */
    public function settings(): array;
}
