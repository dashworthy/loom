<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Data;

use DateTimeImmutable;
use Illuminate\Support\Facades\Lang;

/**
 * Why one column of one row failed. The message never names the column; the caller adds its own label.
 */
final readonly class FieldError
{
    /**
     * @param string                $stepType   the failing step's type(), e.g. 'parse_date'
     * @param string                $messageKey a translation key, e.g. 'loom::errors.not_in_list'
     * @param array<string, string> $parameters the replacements its message needs, e.g. ['input' => 'ZZ']
     */
    public function __construct(
        public string $targetKey,
        public string $stepType,
        public string $messageKey,
        public array $parameters,
        public string|int|float|bool|DateTimeImmutable|null $failedInput,
    ) {}

    /**
     * Translated when asked for, so it follows the locale in effect at display time.
     */
    public function message(?string $locale = null): string
    {
        $message = Lang::get($this->messageKey, $this->parameters, $locale);

        return is_string($message) ? $message : $this->messageKey;
    }
}
