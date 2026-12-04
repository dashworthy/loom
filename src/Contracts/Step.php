<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Contracts;

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;

interface Step
{
    public static function type(): string;

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array;

    /**
     * @param array<array-key, mixed> $settings
     */
    public static function fromSettings(array $settings): static;

    /**
     * @return array<string, mixed>
     */
    public function settings(): array;

    public function apply(Value $value, Row $row): Value;
}
