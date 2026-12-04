<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\StripControlStep;

it('removes control and invisible characters from anywhere in the text', function(string $text, ?string $stripped) {
    expect(new StripControlStep()->apply(new Value($text), new Row([]))->value)->toBe($stripped);
})->with([
    'the example'        => ["Main\tSt\u{200B}reet\r\n", 'Main Street'],
    'a line break'       => ["Unit 4\nMain St", 'Unit 4 Main St'],
    'zero-width chars'   => ["A\u{200C}c\u{200D}m\u{2060}e\u{FEFF}", 'Acme'],
    'soft hyphen'        => ["co\u{00AD}operate", 'cooperate'],
    'other control char' => ["Bell\u{0007}s", 'Bells'],
    'direction mark'     => ["\u{200E}Acme", 'Acme'],
    'only invisible'     => ["\u{200B}\t\r\n", null],
]);

it('leaves blank and non-text values alone', function() {
    expect(new StripControlStep()->apply(new Value(null), new Row([]))->value)->toBeNull()
        ->and(new StripControlStep()->apply(new Value(7), new Row([]))->value)->toBe(7);
});

it('has no settings', function() {
    expect(StripControlStep::type())->toBe('strip_control')
        ->and(StripControlStep::rules())->toBe([])
        ->and(StripControlStep::fromSettings([])->settings())->toBe([]);
});

it('strips control characters from text that isn\'t valid UTF-8, marking each bad byte', function() {
    expect(new StripControlStep()->apply(new Value("Caf\xE9\u{200B}\tbar\x00"), new Row([]))->value)->toBe("Caf\u{FFFD} bar");
});
