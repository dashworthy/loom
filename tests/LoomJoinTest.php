<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;

function mapOne(ColumnPattern $field, array $columns): mixed
{
    return (new Loom(new Pattern([$field])))->map(new Row($columns))->values[$field->targetKey];
}

it('keeps the type of a lone source piece', function() {
    expect(mapOne(new ColumnPattern('qty', [new SourcePiece('qty')]), ['qty' => 12.5]))->toBe(12.5);
});

it('joins pieces into text and keeps the spaces in fixed text', function() {
    $field = new ColumnPattern('name', [new SourcePiece('first'), new TextPiece(' '), new SourcePiece('last')]);

    expect(mapOne($field, ['first' => 'Ada', 'last' => 'Lovelace']))->toBe('Ada Lovelace');
});

it('gives blank when the join is empty', function() {
    expect(mapOne(new ColumnPattern('x', [new SourcePiece('a'), new SourcePiece('b')]), ['a' => null, 'b' => null]))->toBeNull();
});

it('drops trailing zeros from a float when joined', function() {
    expect(mapOne(new ColumnPattern('price', [new SourcePiece('price'), new TextPiece(' USD')]), ['price' => 3.0]))->toBe('3 USD');
});

it('joins a date at midnight as ISO 8601 too', function() {
    $field = new ColumnPattern('when', [new TextPiece('on '), new SourcePiece('day')]);

    expect(mapOne($field, ['day' => new DateTimeImmutable('2024-03-05 00:00:00', new DateTimeZone('UTC'))]))->toBe('on 2024-03-05T00:00:00+00:00');
});

it('joins a date and time as ISO 8601 with its offset', function() {
    $field = new ColumnPattern('when', [new TextPiece('at '), new SourcePiece('time')]);

    expect(mapOne($field, ['time' => new DateTimeImmutable('2024-03-05 14:30:00', new DateTimeZone('UTC'))]))->toBe('at 2024-03-05T14:30:00+00:00');
});

it('joins a boolean as 1 or 0', function() {
    expect(mapOne(new ColumnPattern('flag', [new SourcePiece('flag'), new TextPiece('!')]), ['flag' => false]))->toBe('0!');
});

it('drops a separator beside a blank source when asked', function() {
    $field = new ColumnPattern(
        'place',
        [new SourcePiece('city'), new TextPiece(', '), new SourcePiece('state')],
        dropTextNextToBlank: true,
    );

    expect(mapOne($field, ['city' => 'Austin', 'state' => null]))->toBe('Austin');
});

it('keeps a separator beside a blank source when not asked', function() {
    $field = new ColumnPattern('place', [new SourcePiece('city'), new TextPiece(', '), new SourcePiece('state')]);

    expect(mapOne($field, ['city' => 'Austin', 'state' => null]))->toBe('Austin, ');
});
