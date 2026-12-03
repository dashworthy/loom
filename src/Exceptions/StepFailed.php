<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Exceptions;

use Dashworthy\Loom\Data\FieldError;
use DateTimeImmutable;
use Illuminate\Support\Facades\Lang;
use RuntimeException;

/**
 * Thrown by a step that can't clean its value. The column stops there and reports a FieldError.
 */
final class StepFailed extends RuntimeException
{
    /**
     * @param string                $messageKey a translation key, e.g. 'loom::errors.not_in_list' or 'shout::errors.question'
     * @param array<string, string> $parameters the replacements its message needs, e.g. ['input' => 'ZZ']
     */
    public function __construct(
        public readonly string $messageKey,
        public readonly array $parameters,
        public readonly string|int|float|bool|DateTimeImmutable|null $input,
    ) {
        $message = Lang::get($messageKey, $parameters);

        parent::__construct(is_string($message) ? $message : $messageKey);
    }
}
