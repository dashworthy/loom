<?php

return [

    /*
     | The most a recipe may hold. The recipe validator enforces these, and a mapping editor reads them so it can
     | stop the user before the server does.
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
