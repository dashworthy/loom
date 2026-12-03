<?php

use Dashworthy\Loom\Steps\Checks\MatchesStep;
use Dashworthy\Loom\Steps\Checks\RequireStep;
use Dashworthy\Loom\Steps\Conversions\FormatBooleanStep;
use Dashworthy\Loom\Steps\Conversions\FormatDateStep;
use Dashworthy\Loom\Steps\Conversions\FormatNumberStep;
use Dashworthy\Loom\Steps\Conversions\MapStep;
use Dashworthy\Loom\Steps\Conversions\ParseBooleanStep;
use Dashworthy\Loom\Steps\Conversions\ParseDateStep;
use Dashworthy\Loom\Steps\Conversions\ParseDateTimeStep;
use Dashworthy\Loom\Steps\Conversions\ParseNumberStep;
use Dashworthy\Loom\Steps\Conversions\ParseTimeStep;
use Dashworthy\Loom\Steps\Transforms\CollapseSpacesStep;
use Dashworthy\Loom\Steps\Transforms\IfBlankSourceStep;
use Dashworthy\Loom\Steps\Transforms\IfBlankTextStep;
use Dashworthy\Loom\Steps\Transforms\KeepDigitsStep;
use Dashworthy\Loom\Steps\Transforms\LowerStep;
use Dashworthy\Loom\Steps\Transforms\PadStep;
use Dashworthy\Loom\Steps\Transforms\ReplaceStep;
use Dashworthy\Loom\Steps\Transforms\SplitTakeStep;
use Dashworthy\Loom\Steps\Transforms\TitleCaseStep;
use Dashworthy\Loom\Steps\Transforms\TrimStep;
use Dashworthy\Loom\Steps\Transforms\TruncateStep;
use Dashworthy\Loom\Steps\Transforms\UpperStep;

return [

    /*
     | The steps a stored pattern may use, by kind. A column runs its transforms, then its conversions, then its
     | checks. Add your own classes to the list for their kind, or remove a built-in one to stop patterns using it.
     */
    'transforms' => [
        IfBlankSourceStep::class,
        IfBlankTextStep::class,
        TrimStep::class,
        CollapseSpacesStep::class,
        UpperStep::class,
        LowerStep::class,
        TitleCaseStep::class,
        ReplaceStep::class,
        KeepDigitsStep::class,
        SplitTakeStep::class,
        TruncateStep::class,
        PadStep::class,
    ],

    'conversions' => [
        MapStep::class,
        ParseNumberStep::class,
        FormatNumberStep::class,
        ParseBooleanStep::class,
        FormatBooleanStep::class,
        ParseDateStep::class,
        FormatDateStep::class,
        ParseDateTimeStep::class,
        ParseTimeStep::class,
    ],

    'checks' => [
        RequireStep::class,
        MatchesStep::class,
    ],

    /*
     | The most a pattern may hold. PatternRules enforces these, and a mapping editor can read them to stop the user
     | before the server does. The step limits apply to each kind's list.
     */
    'limits' => [
        'max_fields'      => 200,
        'max_pieces'      => 10,
        'max_piece_steps' => 4,
        'max_field_steps' => 6,
        'max_map_pairs'   => 200,
        'max_text_length' => 255,
    ],

];
