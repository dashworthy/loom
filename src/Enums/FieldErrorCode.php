<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Enums;

/**
 * Why a column failed. Each value is the key of its message in the loom::errors translations.
 */
enum FieldErrorCode: string
{
    case NotADateInFormat = 'not_a_date_in_format';
    case NotADate         = 'not_a_date';
    case NotInList        = 'not_in_list';
}
