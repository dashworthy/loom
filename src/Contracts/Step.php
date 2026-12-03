<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Contracts;

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use InvalidArgumentException;

/**
 * One entry in a flow. It takes a value and returns one: changed (trim), converted (parse_number) or as it was after
 * passing a check (require). Its type, settings rules and settings let the package validate, store and load steps it
 * has never seen. Register the class in config('loom.steps').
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

    /**
     * @throws StepFailed when the value can't be used; the column stops here
     */
    public function apply(Value $value, Row $row): Value;
}
