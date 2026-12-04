<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\TitleCaseStep;

it('title-cases names and addresses, minding the usual exceptions', function(string $text, string $title) {
    expect(new TitleCaseStep()->apply(new Value($text), new Row([]))->value)->toBe($title);
})->with([
    'plain'      => ['ada LOVELACE', 'Ada Lovelace'],
    'Mc'         => ['ronald mcdonald', 'Ronald McDonald'],
    'apostrophe' => ["shaquille o'neal", "Shaquille O'Neal"],
    'hyphen'     => ['mary-jane watson', 'Mary-Jane Watson'],
    'PO Box'     => ['po box 12', 'PO Box 12'],
    'P.O. Box'   => ['p.o. box 12', 'PO Box 12'],
]);

it('has no settings', function() {
    expect(TitleCaseStep::type())->toBe('title_case')
        ->and(TitleCaseStep::fromSettings([])->settings())->toBe([]);
});

it('leaves numbers alone and declares no rules', function() {
    expect(new TitleCaseStep()->apply(new Value(42), new Row([]))->value)->toBe(42)
        ->and(TitleCaseStep::rules())->toBe([]);
});
