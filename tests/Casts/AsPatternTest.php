<?php

use Dashworthy\Loom\Casts\AsPattern;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Steps\Transforms\TrimStep;
use Illuminate\Database\Eloquent\Model;

function castModel(): Model
{
    return new class extends Model {};
}

it('stores a pattern as its JSON', function() {
    $pattern = new Pattern(fields: [new ColumnPattern(targetKey: 'name', pieces: [new SourcePiece(sourceKey: 'Name', transforms: [new TrimStep])])]);

    $stored = new AsPattern()->set(castModel(), 'pattern', $pattern, []);

    expect(json_decode($stored, true))->toBe($pattern->toArray());
});

it('loads the stored JSON back into the same pattern', function() {
    $pattern = new Pattern(fields: [new ColumnPattern(targetKey: 'name', pieces: [new SourcePiece(sourceKey: 'Name', transforms: [new TrimStep])])]);
    $cast    = new AsPattern;

    expect($cast->get(castModel(), 'pattern', $cast->set(castModel(), 'pattern', $pattern, []), []))->toEqual($pattern);
});

it('leaves null as null both ways', function() {
    $cast = new AsPattern;

    expect($cast->get(castModel(), 'pattern', null, []))->toBeNull()
        ->and($cast->set(castModel(), 'pattern', null, []))->toBeNull();
});

it('refuses to store something that is not a pattern', function() {
    new AsPattern()->set(castModel(), 'pattern', ['fields' => []], []);
})->throws(InvalidArgumentException::class, 'The pattern attribute must be a Dashworthy\Loom\Pattern\Pattern');
