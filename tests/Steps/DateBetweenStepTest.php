<?php

use Carbon\CarbonImmutable;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\DateBetweenStep;
use Illuminate\Support\Facades\Validator;

beforeEach(fn() => CarbonImmutable::setTestNow('2024-03-05 23:30:00'));

afterEach(fn() => CarbonImmutable::setTestNow());

function dateBetween(mixed $input, ?string $notBefore = null, ?string $notAfter = null): mixed
{
    return new DateBetweenStep(notBefore: $notBefore, notAfter: $notAfter)->apply(new Value($input), new Row([]))->value;
}

it('passes a date within the bounds through unchanged', function(mixed $input) {
    expect(dateBetween($input, '2024-01-01', 'today+30'))->toBe($input);
})->with([
    'a date and time'      => [new DateTimeImmutable('2024-03-05 18:00:00')],
    'on the first day'     => [new DateTimeImmutable('2024-01-01')],
    'late on the last day' => [new DateTimeImmutable('2024-04-04 23:59:59')],
    'date text'            => ['2024-01-01'],
    'database text'        => ['2024-04-04 23:59:59'],
]);

it('reads text in its own formats, in order', function() {
    expect(new DateBetweenStep(notAfter: 'today', formats: [DateFormat::DayMonthYear])->apply(new Value('05/03/2024'), new Row([]))->value)->toBe('05/03/2024')
        ->and(fn() => new DateBetweenStep(notAfter: 'today', formats: [DateFormat::MonthDayYear])->apply(new Value('03/06/2024'), new Row([])))
        ->toThrow(StepFailed::class, '"03/06/2024" must be on or before 2024-03-05');
});

it('fails a date before not_before', function() {
    dateBetween(new DateTimeImmutable('2024-02-26', new DateTimeZone('UTC')), notBefore: 'today-7');
})->throws(StepFailed::class, '"2024-02-26T00:00:00+00:00" must be on or after 2024-02-27');

it('fails a date after not_after', function() {
    dateBetween(new DateTimeImmutable('2024-03-06 00:00:01', new DateTimeZone('UTC')), notAfter: 'today');
})->throws(StepFailed::class, '"2024-03-06T00:00:01+00:00" must be on or before 2024-03-05');

it('takes today in the app timezone', function() {
    config()->set('app.timezone', 'Pacific/Auckland');

    expect(fn() => dateBetween(new DateTimeImmutable('2024-03-06'), notAfter: 'today'))->not->toThrow(StepFailed::class);
});

it('compares the calendar day the date carries, whatever its timezone', function() {
    expect(fn() => dateBetween(new DateTimeImmutable('2024-03-05 23:00:00', new DateTimeZone('America/New_York')), notAfter: 'today'))->not->toThrow(StepFailed::class)
        ->and(fn() => dateBetween(new DateTimeImmutable('2024-03-06 00:30:00', new DateTimeZone('Pacific/Auckland')), notAfter: 'today'))->toThrow(StepFailed::class, 'must be on or before 2024-03-05');
});

it('fails something that is not a date', function(mixed $input) {
    expect(fn() => dateBetween($input, notBefore: '2024-01-01'))->toThrow(StepFailed::class, 'isn\'t a date');
})->with([
    'a word'        => ['soon'],
    'another order' => ['03/05/2024'],
    'a number'      => [45000],
]);

it('lets blank through', function() {
    expect(dateBetween(null, notBefore: 'today'))->toBeNull();
});

it('round-trips its settings', function() {
    expect(DateBetweenStep::type())->toBe('date_between')
        ->and(DateBetweenStep::fromSettings(['not_before' => '2024-01-01', 'not_after' => 'today+30'])->settings())->toBe(['not_before' => '2024-01-01', 'not_after' => 'today+30', 'date_formats' => null])
        ->and(DateBetweenStep::fromSettings(['not_after' => 'today', 'date_formats' => ['m/d/Y']])->settings())->toBe(['not_before' => null, 'not_after' => 'today', 'date_formats' => ['m/d/Y']]);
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

it('compares the day text writes, even at a clock time daylight saving skips', function() {
    expect(inTimezone('America/New_York', fn() => dateBetween('2024-03-10 02:30', notBefore: '2024-03-10', notAfter: '2024-03-10')))->toBe('2024-03-10 02:30');
});

it('refuses bounds in the wrong order when built', function() {
    expect(fn() => new DateBetweenStep(notBefore: 'today+5', notAfter: 'today'))->toThrow(InvalidArgumentException::class, 'must not be after its not_after')
        ->and(new DateBetweenStep(notBefore: 'today', notAfter: '2000-01-01')->notAfter)->toBe('2000-01-01');
});
