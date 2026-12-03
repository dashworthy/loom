<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Validation;

enum RecipeViolationCode: string
{
    case UnknownTarget   = 'unknown_target';
    case DuplicateTarget = 'duplicate_target';
    case MissingRequired = 'missing_required';
    case NoPieces        = 'no_pieces';
    case TooMany         = 'too_many';
    case InvalidStep     = 'invalid_step';
    case InvalidText     = 'invalid_text';
}
