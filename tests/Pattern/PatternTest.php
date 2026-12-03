<?php

use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\TextPiece;

it('keeps its columns in output order', function() {
    $name    = new ColumnPattern(targetKey: 'name', pieces: [new TextPiece(text: 'Ada')]);
    $country = new ColumnPattern(targetKey: 'country', pieces: [new TextPiece(text: 'US')]);

    expect(new Pattern(fields: [$name, $country])->fields)->toBe([$name, $country]);
});
