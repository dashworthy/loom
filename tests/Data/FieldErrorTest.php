<?php

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\FieldError;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\FieldErrorCode;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Steps\FormatDateStep;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\ParseDateStep;

function failOne(Step $step, string $input): FieldError
{
    $pattern = new Pattern(fields: [new ColumnPattern(targetKey: 'x', pieces: [new SourcePiece(sourceKey: 'x')], steps: [$step])]);

    return new Loom(pattern: $pattern)->map(row: new Row(cells: ['x' => $input]))->errors['x'];
}

it('gives each failure a code and the parameters its message needs', function(Step $step, string $input, FieldErrorCode $code, array $parameters) {
    $error = failOne($step, $input);

    expect($error->code)->toBe($code)
        ->and($error->parameters)->toBe($parameters);
})->with([
    'parse date'  => [new ParseDateStep(format: DateFormat::MonthDayYear), '13/45/2024', FieldErrorCode::NotADateInFormat, ['input' => '13/45/2024', 'format' => 'MM/DD/YYYY']],
    'format date' => [new FormatDateStep(format: DateFormat::MonthDayYear), 'soon', FieldErrorCode::NotADate, ['input' => 'soon']],
    'map'         => [new MapStep(pairs: ['AA' => 'Alpha'], unmatched: Unmatched::Fail), 'ZZ', FieldErrorCode::NotInList, ['input' => 'ZZ']],
]);

it('builds the English message from the package translations', function() {
    expect(failOne(new MapStep(pairs: ['AA' => 'Alpha'], unmatched: Unmatched::Fail), 'ZZ')->message())->toBe('"ZZ" isn\'t in the list');
});

it('translates the message into another locale', function() {
    app('translator')->addLines(['errors.not_in_list' => '« :input » n\'est pas dans la liste'], 'fr', 'loom');

    expect(failOne(new MapStep(pairs: ['AA' => 'Alpha'], unmatched: Unmatched::Fail), 'ZZ')->message(locale: 'fr'))
        ->toBe('« ZZ » n\'est pas dans la liste');
});

it('uses the current locale when no locale is given', function() {
    app('translator')->addLines(['errors.not_a_date' => '« :input » n\'est pas une date'], 'fr', 'loom');
    app()->setLocale('fr');

    expect(failOne(new FormatDateStep(format: DateFormat::MonthDayYear), 'soon')->message())->toBe('« soon » n\'est pas une date');
});
