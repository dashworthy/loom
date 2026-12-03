<?php

use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Steps\Transforms\TrimStep;

it('names the source it reads and has no steps of any kind unless told', function() {
    $piece = new SourcePiece(sourceKey: 'First');

    expect($piece->sourceKey)->toBe('First')
        ->and($piece->transforms)->toBe([])
        ->and($piece->conversions)->toBe([])
        ->and($piece->checks)->toBe([]);
});

it('keeps its own transforms', function() {
    $trim = new TrimStep;

    expect(new SourcePiece(sourceKey: 'First', transforms: [$trim])->transforms)->toBe([$trim]);
});
