<?php

use Carbon\CarbonImmutable;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\DateBetweenStep;
use Illuminate\Support\Facades\Validator;

beforeEach(fn() => CarbonImmutable::setTestNow('2024-03-05 23:30:00'));

afterEach(fn() => CarbonImmutable::setTestNow());

function dateBetween(mixed $cell, ?string $notBefore = null, ?string $notAfter = null): mixed
{
    return new DateBetweenStep(notBefore: $notBefore, notAfter: $notAfter)->apply(new Value($cell), new Row([]))->cell;
}

it('passes a date within the bounds through unchanged', function(mixed $cell) {
    expect(dateBetween($cell, '2024-01-01', 'today+30'))->toBe($cell);
})->with([
    'a date cell'        => [new DateTimeImmutable('2024-03-05 18:00:00')],
    'date text'          => ['2024-01-01'],
    'database date-time' => ['2024-04-04 23:59:59'],
]);

it('fails a date before not_before', function() {
    dateBetween('2024-02-26', notBefore: 'today-7');
})->throws(StepFailed::class, '"2024-02-26" must be on or after 2024-02-27');

it('fails a date after not_after', function() {
    dateBetween(new DateTimeImmutable('2024-03-06 00:00:01'), notAfter: 'today');
})->throws(StepFailed::class, '"2024-03-06" must be on or before 2024-03-05');

it('takes today in the app timezone', function() {
    config()->set('app.timezone', 'Pacific/Auckland');

    expect(fn() => dateBetween('2024-03-06', notAfter: 'today'))->not->toThrow(StepFailed::class);
});

it('fails something that is not a date', function(mixed $cell) {
    expect(fn() => dateBetween($cell, notBefore: '2024-01-01'))->toThrow(StepFailed::class, 'isn\'t a date');
})->with([
    'a word'        => ['soon'],
    'another order' => ['03/05/2024'],
    'a number'      => [45000],
    'a time of day' => [new DateTimeImmutable('1899-12-30 14:30:00')],
]);

it('lets blank through', function() {
    expect(dateBetween(null, notBefore: 'today'))->toBeNull();
});

it('round-trips its settings', function() {
    expect(DateBetweenStep::type())->toBe('date_between')
        ->and(DateBetweenStep::fromSettings(['not_before' => '2024-01-01', 'not_after' => 'today+30'])->settings())->toBe(['not_before' => '2024-01-01', 'not_after' => 'today+30'])
        ->and(DateBetweenStep::fromSettings(['not_after' => 'today'])->settings())->toBe(['not_before' => null, 'not_after' => 'today']);
});

it('accepts a Y-m-d date or today with an offset, and needs at least one bound', function() {
    expect(Validator::make([], DateBetweenStep::rules())->errors()->keys())->toBe(['not_before', 'not_after'])
        ->and(Validator::make(['not_before' => 'tomorrow', 'not_after' => '2024-13-01'], DateBetweenStep::rules())->errors()->keys())->toBe(['not_before', 'not_after'])
        ->and(Validator::make(['not_before' => 'today-7', 'not_after' => '2024-12-31'], DateBetweenStep::rules())->errors()->keys())->toBe([]);
});

it('refuses a bad bound when loading', function(array $settings) {
    expect(fn() => DateBetweenStep::fromSettings($settings))->toThrow(InvalidArgumentException::class);
})->with([
    'no bound'           => [[]],
    'a word'             => [['not_before' => 'tomorrow']],
    'an impossible date' => [['not_after' => '2024-02-30']],
]);
