<?php

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Steps\TrimStep;
use Dashworthy\ColumnMapping\Value;

it('turns text that is only spaces into blank', function() {
    expect((new TrimStep)->apply(new Value('   '), new Row([]))->cell)->toBeNull();
});

it('removes Unicode whitespace from both ends', function() {
    expect((new TrimStep)->apply(new Value("\u{FEFF}\u{00A0} Acme \t"), new Row([]))->cell)->toBe('Acme');
});

it('trims the invisible characters the PR baseline trimmed', function(string $text) {
    expect((new TrimStep)->apply(new Value($text), new Row([]))->cell)->toBe('x');
})->with([
    'zero-width joiner' => ["x\u{200D}"],
    'soft hyphen'       => ["\u{00AD}x"],
    'hangul filler'     => ["x\u{3164}"],
    'mixed run'         => ["\u{FEFF}\u{00A0} \tx\u{2060}\u{200B}"],
]);

it('falls back to a plain trim when the text is not valid UTF-8', function() {
    expect((new TrimStep)->apply(new Value("  caf\xE9  "), new Row([]))->cell)->toBe("caf\xE9");
});

it('leaves numbers alone', function() {
    expect((new TrimStep)->apply(new Value(7), new Row([]))->cell)->toBe(7);
});

it('is a trim step', function() {
    expect((new TrimStep)->type())->toBe(StepType::Trim);
});
