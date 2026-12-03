<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Steps;

enum StepType: string
{
    case IfBlankSource = 'if_blank_source';
    case IfBlankText   = 'if_blank_text';
    case Trim          = 'trim';
    case Upper         = 'upper';
    case Lower         = 'lower';
    case ParseDate     = 'parse_date';
    case FormatDate    = 'format_date';
    case Map           = 'map';
}
