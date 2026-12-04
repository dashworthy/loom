<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Exceptions;

use DateTimeImmutable;
use Illuminate\Support\Facades\Lang;
use RuntimeException;

final class StepFailed extends RuntimeException
{
    /**
     * @param array<string, string> $parameters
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
