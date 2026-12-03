<?php

use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\SourcePiece;

it('has no steps of any kind, keeps text beside blanks and has no label unless told', function() {
    $column = new ColumnPattern(targetKey: 'name', pieces: [new SourcePiece(sourceKey: 'Name')]);

    expect($column->transforms)->toBe([])
        ->and($column->conversions)->toBe([])
        ->and($column->checks)->toBe([])
        ->and($column->dropTextNextToBlank)->toBeFalse()
        ->and($column->label)->toBeNull();
});

it('keeps its pieces in order', function() {
    $first  = new SourcePiece(sourceKey: 'First');
    $last   = new SourcePiece(sourceKey: 'Last');
    $column = new ColumnPattern(targetKey: 'name', pieces: [$first, $last]);

    expect($column->pieces)->toBe([$first, $last]);
});
