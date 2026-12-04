<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\AddDaysStep;
use Illuminate\Support\Facades\Validator;

function addDays(mixed $cell, ?int $days = null, ?string $sourceKey = null, array $cells = []): mixed
{
    return new AddDaysStep(days: $days, sourceKey: $sourceKey)->apply(new Value($cell), new Row($cells))->cell;
}

it('moves a date by a fixed number of days', function(mixed $cell, int $days, string $moved) {
    expect(addDays($cell, $days))->toEqual(new DateTimeImmutable($moved));
})->with([
    'forwards'              => [new DateTimeImmutable('2024-02-27'), 3, '2024-03-01'],
    'backwards'             => [new DateTimeImmutable('2024-03-01'), -1, '2024-02-29'],
    'keeps the time of day' => [new DateTimeImmutable('2024-03-05 14:30:00'), 30, '2024-04-04 14:30:00'],
]);

it('moves a date by the days in another column', function(mixed $offset) {
    expect(addDays(new DateTimeImmutable('2024-03-05'), sourceKey: 'Terms', cells: ['Terms' => $offset]))->toEqual(new DateTimeImmutable('2024-04-04'));
})->with([
    'an int'            => [30],
    'a whole float'     => [30.0],
    'whole number text' => [' 30 '],
    'signed text'       => ['+30'],
]);

it('leaves the date as it was when the other column is blank', function() {
    $date = new DateTimeImmutable('2024-03-05');

    expect(addDays($date, sourceKey: 'Terms', cells: ['Terms' => '']))->toBe($date);
});

it('fails an offset that is not a whole number', function(mixed $offset, string $message) {
    expect(fn() => addDays(new DateTimeImmutable('2024-03-05'), sourceKey: 'Terms', cells: ['Terms' => $offset]))->toThrow(StepFailed::class, $message);
})->with([
    'words'     => ['30 days', '"30 days" isn\'t a number'],
    'a decimal' => [30.5, '"30.5" isn\'t a number'],
    'a yes'     => [true, '"1" isn\'t a number'],
    'a date'    => [new DateTimeImmutable('2024-01-30'), '"2024-01-30" isn\'t a number'],
]);

it('fails anything but a date, text included', function(mixed $cell, string $message) {
    expect(fn() => addDays($cell, 1))->toThrow(StepFailed::class, $message);
})->with([
    'date text'     => ['2024-03-05', '"2024-03-05" isn\'t a date'],
    'other text'    => ['05/03/2024', '"05/03/2024" isn\'t a date'],
    'a number'      => [45356, '"45356" isn\'t a date'],
]);

it('lets blank through', function() {
    expect(addDays(null, 1))->toBeNull();
});

it('round-trips its settings', function() {
    expect(AddDaysStep::type())->toBe('add_days')
        ->and(AddDaysStep::fromSettings(['days' => -7])->settings())->toBe(['days' => -7, 'source_key' => null])
        ->and(AddDaysStep::fromSettings(['source_key' => 'Terms'])->settings())->toBe(['days' => null, 'source_key' => 'Terms']);
});

it('needs exactly one of days and source_key', function(array $settings, array $errors) {
    expect(Validator::make($settings, AddDaysStep::rules())->errors()->keys())->toBe($errors);
})->with([
    'neither'       => [[], ['days', 'source_key']],
    'both'          => [['days' => 3, 'source_key' => 'Terms'], ['days']],
    'too many days' => [['days' => 36501], ['days']],
    'days'          => [['days' => -36500], []],
    'source key'    => [['source_key' => 'Terms'], []],
]);

it('refuses neither or both when built', function() {
    expect(fn() => new AddDaysStep)->toThrow(InvalidArgumentException::class)
        ->and(fn() => new AddDaysStep(days: 1, sourceKey: 'Terms'))->toThrow(InvalidArgumentException::class);
});
