<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\Transforms\TitleCaseStep;

it('title-cases names and addresses, minding the usual exceptions', function(string $text, string $title) {
    expect(new TitleCaseStep()->transform(new Value($text), new Row([]))->cell)->toBe($title);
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
