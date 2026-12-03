<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Data;

use Dashworthy\Loom\Enums\FieldErrorCode;
use Dashworthy\Loom\Enums\StepType;
use DateTimeImmutable;
use Illuminate\Support\Facades\Lang;

/**
 * Why one column of one row failed. The message never names the column; the caller adds its own label.
 */
final readonly class FieldError
{
    /**
     * @param array<string, string> $parameters the replacements its message needs, e.g. ['input' => 'ZZ']
     */
    public function __construct(
        public string $targetKey,
        public StepType $stepType,
        public FieldErrorCode $code,
        public array $parameters,
        public string|int|float|bool|DateTimeImmutable|null $failedInput,
    ) {}

    /**
     * Translated when asked for, so it follows the locale in effect at display time.
     */
    public function message(?string $locale = null): string
    {
        $message = Lang::get("loom::errors.{$this->code->value}", $this->parameters, $locale);

        return is_string($message) ? $message : $this->code->value;
    }
}
