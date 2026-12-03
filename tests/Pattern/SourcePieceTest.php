<?php

use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Steps\TrimStep;

it('names the source it reads and has no steps of any kind unless told', function() {
    $piece = new SourcePiece(sourceKey: 'First');

    expect($piece->sourceKey)->toBe('First')
        ->and($piece->flow)->toBe([]);
});

it('keeps its own flow', function() {
    $trim = new TrimStep;

    expect(new SourcePiece(sourceKey: 'First', flow: [$trim])->flow)->toBe([$trim]);
});
