<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Fields;

enum FieldType: string
{
    case Text     = 'text';
    case Number   = 'number';
    case Date     = 'date';
    case DateTime = 'datetime';
    case Boolean  = 'boolean';
}
