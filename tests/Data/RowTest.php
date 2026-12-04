<?php

use Dashworthy\Loom\Data\Row;

it('reports a row blank when every value is null, so fixed text never makes it a record', function() {
    expect((new Row(['a' => null, 'b' => null]))->isBlank())->toBeTrue();
});

it('does not report a row blank when a value is the text "0"', function() {
    expect((new Row(['a' => '0', 'b' => null]))->isBlank())->toBeFalse();
});

it('turns a mutable date value into an immutable one', function() {
    $row = new Row(['day' => new DateTime('2024-03-05 00:00:00')]);

    expect($row->get('day'))->toEqual(new DateTimeImmutable('2024-03-05 00:00:00'))
        ->and($row->get('day'))->toBeInstanceOf(DateTimeImmutable::class);
});

it('refuses a value that is not text, a number, a bool, a date or null', function() {
    new Row(['a' => ['nested']]);
})->throws(InvalidArgumentException::class);

it('gives null for a source key the row does not have', function() {
    expect((new Row(['a' => 'x']))->get('missing'))->toBeNull();
});
