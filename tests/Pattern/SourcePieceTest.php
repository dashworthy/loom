<?php

use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Steps\Transforms\TrimStep;

it('names the source it reads and has no steps unless told', function() {
    $piece = new SourcePiece(sourceKey: 'First');

    expect($piece->sourceKey)->toBe('First')
        ->and($piece->steps)->toBe([]);
});

it('keeps its own steps', function() {
    $trim = new TrimStep;

    expect(new SourcePiece(sourceKey: 'First', steps: [$trim])->steps)->toBe([$trim]);
});
