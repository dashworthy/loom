<?php

use Dashworthy\ColumnMapping\Mapper;
use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\Row;

function mapOne(FieldRecipe $field, array $cells): mixed
{
    return (new Mapper(new Recipe([$field])))->map(new Row($cells))->values[$field->targetKey];
}

it('keeps the type of a lone source piece', function() {
    expect(mapOne(new FieldRecipe('qty', [new SourcePiece('qty')]), ['qty' => 12.5]))->toBe(12.5);
});

it('joins pieces into text and keeps the spaces in fixed text', function() {
    $field = new FieldRecipe('name', [new SourcePiece('first'), new TextPiece(' '), new SourcePiece('last')]);

    expect(mapOne($field, ['first' => 'Ada', 'last' => 'Lovelace']))->toBe('Ada Lovelace');
});

it('gives blank when the join is empty', function() {
    expect(mapOne(new FieldRecipe('x', [new SourcePiece('a'), new SourcePiece('b')]), ['a' => null, 'b' => null]))->toBeNull();
});

it('drops trailing zeros from a float when joined', function() {
    expect(mapOne(new FieldRecipe('price', [new SourcePiece('price'), new TextPiece(' USD')]), ['price' => 3.0]))->toBe('3 USD');
});

it('joins a date as Y-m-d', function() {
    $field = new FieldRecipe('when', [new TextPiece('on '), new SourcePiece('day')]);

    expect(mapOne($field, ['day' => new DateTimeImmutable('2024-03-05 00:00:00')]))->toBe('on 2024-03-05');
});

it('joins an Excel time of day as H:i:s', function() {
    $field = new FieldRecipe('when', [new TextPiece('at '), new SourcePiece('time')]);

    expect(mapOne($field, ['time' => new DateTimeImmutable('1899-12-30 14:30:00')]))->toBe('at 14:30:00');
});

it('joins a boolean as 1 or 0', function() {
    expect(mapOne(new FieldRecipe('flag', [new SourcePiece('flag'), new TextPiece('!')]), ['flag' => false]))->toBe('0!');
});

it('drops a separator beside a blank source when asked', function() {
    $field = new FieldRecipe(
        'place',
        [new SourcePiece('city'), new TextPiece(', '), new SourcePiece('state')],
        dropTextNextToBlank: true,
    );

    expect(mapOne($field, ['city' => 'Austin', 'state' => null]))->toBe('Austin');
});

it('keeps a separator beside a blank source when not asked', function() {
    $field = new FieldRecipe('place', [new SourcePiece('city'), new TextPiece(', '), new SourcePiece('state')]);

    expect(mapOne($field, ['city' => 'Austin', 'state' => null]))->toBe('Austin, ');
});
