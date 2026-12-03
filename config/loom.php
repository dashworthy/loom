<?php

use Dashworthy\Loom\Support\StepRegistry;

return [

    /*
     | The steps a stored pattern may use. Add your own Step classes after the built-in ones.
     */
    'steps' => [
        ...StepRegistry::BUILT_IN,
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
