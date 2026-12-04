<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\AddDaysStep;
use Dashworthy\Loom\Support\DateReader;

it('is blank when null or empty text', function(mixed $input) {
    expect(new Value($input)->isBlank())->toBeTrue();
})->with(['null' => [null], 'empty text' => ['']]);

it('is not blank for zero, false or a space', function(mixed $input) {
    expect(new Value($input)->isBlank())->toBeFalse();
})->with(['text zero' => ['0'], 'number zero' => [0], 'false' => [false], 'a space' => [' ']]);

it('turns its value into text by the join rules', function(mixed $input, string $text) {
    expect(new Value($input)->asText())->toBe($text);
})->with([
    'null'           => [null, ''],
    'text'           => ['Ada', 'Ada'],
    'int'            => [42, '42'],
    'float'          => [3.0, '3'],
    'decimal'        => [1.50, '1.5'],
    'true'           => [true, '1'],
    'false'          => [false, '0'],
    'midnight'       => [new DateTimeImmutable('2024-03-05 00:00:00', new DateTimeZone('UTC')), '2024-03-05T00:00:00+00:00'],
    'date and time'  => [new DateTimeImmutable('2024-03-05 10:15:00', new DateTimeZone('UTC')), '2024-03-05T10:15:00+00:00'],
    'its own offset' => [new DateTimeImmutable('2024-03-05 10:15:00', new DateTimeZone('-05:00')), '2024-03-05T10:15:00-05:00'],
]);

it('joins a date as text a date step reads back to the same moment', function(DateTimeImmutable $date) {
    $text = new Value($date)->asText();

    expect(new AddDaysStep(days: 0)->apply(new Value($text), new Row([]))->value)->toBe($text)
        ->and(DateReader::read(new Value($text))['date'] ?? null)->toEqual($date);
})->with([
    'midnight'      => [new DateTimeImmutable('2024-03-05 00:00:00')],
    'date and time' => [new DateTimeImmutable('2024-03-05 14:30:00', new DateTimeZone('+13:00'))],
]);

it('writes NAN as NAN, without the warning a cast gives', function() {
    expect(new Value(NAN)->asText())->toBe('NAN');
});
