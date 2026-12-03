<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Exceptions;

use Dashworthy\Loom\Enums\FieldErrorCode;
use DateTimeImmutable;
use Illuminate\Support\Facades\Lang;
use RuntimeException;

final class StepFailed extends RuntimeException
{
    /**
     * @param array<string, string> $parameters the replacements its message needs, e.g. ['input' => 'ZZ']
     */
    public function __construct(
        public readonly FieldErrorCode $errorCode,
        public readonly array $parameters,
        public readonly string|int|float|bool|DateTimeImmutable|null $input,
    ) {
        parent::__construct(Lang::get("loom::errors.{$errorCode->value}", $parameters));
    }
}
