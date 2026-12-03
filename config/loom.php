<?php

use Dashworthy\Loom\Checks\MatchesStep;
use Dashworthy\Loom\Checks\RequireStep;
use Dashworthy\Loom\Conversions\FormatBooleanStep;
use Dashworthy\Loom\Conversions\FormatDateStep;
use Dashworthy\Loom\Conversions\FormatNumberStep;
use Dashworthy\Loom\Conversions\MapStep;
use Dashworthy\Loom\Conversions\ParseBooleanStep;
use Dashworthy\Loom\Conversions\ParseDateStep;
use Dashworthy\Loom\Conversions\ParseDateTimeStep;
use Dashworthy\Loom\Conversions\ParseNumberStep;
use Dashworthy\Loom\Conversions\ParseTimeStep;
use Dashworthy\Loom\Transforms\CollapseSpacesStep;
use Dashworthy\Loom\Transforms\IfBlankSourceStep;
use Dashworthy\Loom\Transforms\IfBlankTextStep;
use Dashworthy\Loom\Transforms\KeepDigitsStep;
use Dashworthy\Loom\Transforms\LowerStep;
use Dashworthy\Loom\Transforms\PadStep;
use Dashworthy\Loom\Transforms\ReplaceStep;
use Dashworthy\Loom\Transforms\SplitTakeStep;
use Dashworthy\Loom\Transforms\TitleCaseStep;
use Dashworthy\Loom\Transforms\TrimStep;
use Dashworthy\Loom\Transforms\TruncateStep;
use Dashworthy\Loom\Transforms\UpperStep;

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
