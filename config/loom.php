<?php

use Dashworthy\Loom\Steps\CollapseSpacesStep;
use Dashworthy\Loom\Steps\FormatBooleanStep;
use Dashworthy\Loom\Steps\FormatDateStep;
use Dashworthy\Loom\Steps\FormatNumberStep;
use Dashworthy\Loom\Steps\IfBlankSourceStep;
use Dashworthy\Loom\Steps\IfBlankTextStep;
use Dashworthy\Loom\Steps\KeepDigitsStep;
use Dashworthy\Loom\Steps\LowerStep;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\MatchesStep;
use Dashworthy\Loom\Steps\PadStep;
use Dashworthy\Loom\Steps\ParseBooleanStep;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\ParseDateTimeStep;
use Dashworthy\Loom\Steps\ParseNumberStep;
use Dashworthy\Loom\Steps\ParseTimeStep;
use Dashworthy\Loom\Steps\ReplaceStep;
use Dashworthy\Loom\Steps\RequireStep;
use Dashworthy\Loom\Steps\SplitTakeStep;
use Dashworthy\Loom\Steps\TitleCaseStep;
use Dashworthy\Loom\Steps\TrimStep;
use Dashworthy\Loom\Steps\TruncateStep;
use Dashworthy\Loom\Steps\UpperStep;

return [

    /*
     | The steps a stored pattern may use. Add your own Step classes here, or remove a built-in one to stop patterns
     | from using it.
     */
    'steps' => [
        IfBlankSourceStep::class,
        IfBlankTextStep::class,
        TrimStep::class,
        UpperStep::class,
        LowerStep::class,
        ParseDateStep::class,
        FormatDateStep::class,
        MapStep::class,
        ParseNumberStep::class,
        FormatNumberStep::class,
        ParseBooleanStep::class,
        FormatBooleanStep::class,
        ParseDateTimeStep::class,
        ParseTimeStep::class,
        CollapseSpacesStep::class,
        TitleCaseStep::class,
        ReplaceStep::class,
        KeepDigitsStep::class,
        SplitTakeStep::class,
        TruncateStep::class,
        PadStep::class,
        RequireStep::class,
        MatchesStep::class,
    ],

    /*
     | The most a pattern may hold. PatternRules enforces these, and a mapping editor can read them to stop the user
     | before the server does.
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
