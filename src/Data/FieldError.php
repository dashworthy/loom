<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Data;

use DateTimeImmutable;
use Illuminate\Support\Facades\Lang;

final readonly class FieldError
{
    /**
     * @param array<string, string> $parameters
     */
    public function __construct(
        public string $targetKey,
        public string $stepType,
        public string $messageKey,
        public array $parameters,
        public string|int|float|bool|DateTimeImmutable|null $failedInput,
    ) {}

    public function message(?string $locale = null): string
    {
        $message = Lang::get($this->messageKey, $this->parameters, $locale);

        return is_string($message) ? $message : $this->messageKey;
    }
}
