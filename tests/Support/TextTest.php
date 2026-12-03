<?php

use Dashworthy\ColumnMapping\Support\Text;

it('trims the invisible characters the PR baseline trimmed', function(string $text) {
    expect(Text::trim($text))->toBe('x');
})->with([
    'zero-width joiner' => ["x\u{200D}"],
    'soft hyphen'       => ["\u{00AD}x"],
    'hangul filler'     => ["x\u{3164}"],
    'mixed run'         => ["\u{FEFF}\u{00A0} \tx\u{2060}\u{200B}"],
]);

it('falls back to a plain trim when the text is not valid UTF-8', function() {
    expect(Text::trim("  caf\xE9  "))->toBe("caf\xE9");
});

it('leaves inner whitespace alone', function() {
    expect(Text::trim(' a  b '))->toBe('a  b');
});
