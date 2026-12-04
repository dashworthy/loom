<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\AddDaysStep;
use Illuminate\Support\Facades\Validator;

function addDays(mixed $input, ?int $days = null, ?string $sourceKey = null, array $columns = [], array $formats = []): mixed
{
    return new AddDaysStep(days: $days, sourceKey: $sourceKey, formats: $formats)->apply(new Value($input), new Row($columns))->value;
}

it('moves a date by a fixed number of days', function(string $date, int $days, string $moved) {
    $utc = new DateTimeZone('UTC');

    expect(addDays(new DateTimeImmutable($date, $utc), $days))->toEqual(new DateTimeImmutable($moved, $utc));
})->with([
    'forwards'              => ['2024-02-27', 3, '2024-03-01'],
    'backwards'             => ['2024-03-01', -1, '2024-02-29'],
    'keeps the time of day' => ['2024-03-05 14:30:00', 30, '2024-04-04 14:30:00'],
]);

it('moves a date by the days in another column', function(mixed $offset) {
    expect(addDays(new DateTimeImmutable('2024-03-05'), sourceKey: 'Terms', columns: ['Terms' => $offset]))->toEqual(new DateTimeImmutable('2024-04-04'));
})->with([
    'an int'            => [30],
    'a whole float'     => [30.0],
    'whole number text' => [' 30 '],
    'signed text'       => ['+30'],
]);

it('leaves the date as it was when the other column is blank', function() {
    $date = new DateTimeImmutable('2024-03-05');

    expect(addDays($date, sourceKey: 'Terms', columns: ['Terms' => '']))->toBe($date);
});

it('fails an offset that is not a whole number, naming its column and keeping the date as the input', function(mixed $offset, string $message) {
    try {
        addDays('2024-03-05', sourceKey: 'Terms', columns: ['Terms' => $offset]);
    } catch (StepFailed $failure) {
        expect($failure->getMessage())->toBe($message)
            ->and($failure->messageKey)->toBe('loom::errors.offset_not_whole')
            ->and($failure->input)->toBe('2024-03-05');

        return;
    }

    $this->fail('The step did not fail.');
})->with([
    'words'     => ['Net 30', '"Net 30" in "Terms" isn\'t a whole number of days'],
    'a decimal' => [30.5, '"30.5" in "Terms" isn\'t a whole number of days'],
    'a yes'     => [true, '"1" in "Terms" isn\'t a whole number of days'],
    'a date'    => [new DateTimeImmutable('2024-01-30', new DateTimeZone('UTC')), '"2024-01-30T00:00:00+00:00" in "Terms" isn\'t a whole number of days'],
]);

it('fails an offset beyond about a hundred years, as the days setting does', function(mixed $offset) {
    try {
        addDays('2024-03-05', sourceKey: 'Terms', columns: ['Terms' => $offset]);
    } catch (StepFailed $failure) {
        expect($failure->getMessage())->toBe('"' . $offset . '" in "Terms" must be from -36500 to 36500 days')
            ->and($failure->input)->toBe('2024-03-05');

        return;
    }

    $this->fail('The step did not fail.');
})->with([
    'a serial date'   => [45356],
    'a date as text'  => ['20240305'],
    'the largest int' => [PHP_INT_MAX],
    'too far back'    => [-36501],
]);

it('takes an offset at either end of the range', function() {
    expect(addDays('2024-03-05', sourceKey: 'Terms', columns: ['Terms' => 36500]))->toBe('2124-02-10')
        ->and(addDays('2024-03-05', sourceKey: 'Terms', columns: ['Terms' => -36500]))->toBe('1924-03-30');
});

it('gives text back in the format it read', function(string $text, array $formats, string $moved) {
    expect(addDays($text, 30, formats: $formats))->toBe($moved);
})->with([
    'Y-m-d'                       => [' 2024-03-05 ', [], '2024-04-04'],
    'database date-time'          => ['2024-03-05 14:30:00', [], '2024-04-04 14:30:00'],
    'without seconds'             => ['2024-03-05 14:30', [], '2024-04-04 14:30'],
    'ISO'                         => ['2024-03-05T14:30:00', [], '2024-04-04T14:30:00'],
    'ISO with an offset'          => ['2024-03-05T14:30:00+13:00', [], '2024-04-04T14:30:00+13:00'],
    'a listed format'             => ['03/05/2024', [DateFormat::MonthDayYear], '04/04/2024'],
    'the first listed that reads' => ['31/01/2024', [DateFormat::MonthDayYear, DateFormat::DayMonthYear], '01/03/2024'],
]);

it('leaves text as it was when the other column is blank', function() {
    expect(addDays('2024-03-05', sourceKey: 'Terms', columns: ['Terms' => null]))->toBe('2024-03-05');
});

it('fails anything it cannot read as a date, never guessing an order', function(mixed $input, string $message) {
    expect(fn() => addDays($input, 1))->toThrow(StepFailed::class, $message);
})->with([
    'a word'            => ['soon', '"soon" isn\'t a date'],
    'an unlisted order' => ['05/03/2024', '"05/03/2024" isn\'t a date'],
    'an impossible day' => ['2024-02-30', '"2024-02-30" isn\'t a date'],
    'a two-digit year'  => ['24-03-05', '"24-03-05" isn\'t a date'],
    'a time on its own' => ['14:30', '"14:30" isn\'t a date'],
    'a number'          => [45356, '"45356" isn\'t a date'],
]);

it('lets blank through', function() {
    expect(addDays(null, 1))->toBeNull();
});

it('round-trips its settings', function() {
    expect(AddDaysStep::type())->toBe('add_days')
        ->and(AddDaysStep::fromSettings(['days' => -7])->settings())->toBe(['days' => -7, 'source_key' => null, 'date_formats' => null])
        ->and(AddDaysStep::fromSettings(['source_key' => 'Terms', 'date_formats' => ['d/m/Y']])->settings())->toBe(['days' => null, 'source_key' => 'Terms', 'date_formats' => ['d/m/Y']]);
});

it('needs exactly one of days and source_key', function(array $settings, array $errors) {
    expect(Validator::make($settings, AddDaysStep::rules())->errors()->keys())->toBe($errors);
})->with([
    'neither'       => [[], ['days', 'source_key']],
    'both'          => [['days' => 3, 'source_key' => 'Terms'], ['days']],
    'too many days' => [['days' => 36501], ['days']],
    'days'          => [['days' => -36500], []],
    'a bad format'  => [['days' => 1, 'date_formats' => ['Y/m']], ['date_formats.0']],
    'with formats'  => [['days' => 1, 'date_formats' => ['d/m/Y'], 'source_key' => null], []],
    'source key'    => [['source_key' => 'Terms'], []],
]);

it('refuses neither or both when built', function() {
    expect(fn() => new AddDaysStep)->toThrow(InvalidArgumentException::class)
        ->and(fn() => new AddDaysStep(days: 1, sourceKey: 'Terms'))->toThrow(InvalidArgumentException::class);
});

it('keeps the clock time it read across a daylight saving change', function(string $text, int $days, string $moved) {
    expect(inTimezone('America/New_York', fn() => addDays($text, $days)))->toBe($moved);
})->with([
    'into the spring-forward day' => ['2024-03-09 02:30', 1, '2024-03-10 02:30'],
    'across it'                   => ['2024-03-09 12:00', 2, '2024-03-11 12:00'],
    'into the fall-back day'      => ['2024-11-02 01:30:00', 1, '2024-11-03 01:30:00'],
]);

it('writes a two-digit year back with four digits, so it never crosses the century pivot', function() {
    expect(addDays('12/31/69', 1, formats: [DateFormat::MonthDayShortYear]))->toBe('01/01/2070')
        ->and(addDays('03/05/24', 30, formats: [DateFormat::MonthDayShortYear]))->toBe('04/04/2024');
});
