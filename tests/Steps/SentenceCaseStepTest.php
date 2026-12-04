<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\SentenceCaseStep;

it('writes text in sentence case', function(string $text, string $sentence) {
    expect(new SentenceCaseStep()->apply(new Value($text), new Row([]))->value)->toBe($sentence);
})->with([
    'shouting'          => ['PLEASE PLACE BEHIND GATE. CALL FIRST!', 'Please place behind gate. Call first!'],
    'a question'        => ['is it open? ring twice', 'Is it open? Ring twice'],
    'leading quote'     => ['"ÉTÉ" CLOSED', '"Été" closed'],
    'no space after'    => ['V1.2 LATEST', 'V1.2 latest'],
]);

it('leaves blank and non-text values alone', function() {
    expect(new SentenceCaseStep()->apply(new Value(null), new Row([]))->value)->toBeNull()
        ->and(new SentenceCaseStep()->apply(new Value(42), new Row([]))->value)->toBe(42);
});

it('has no settings', function() {
    expect(SentenceCaseStep::type())->toBe('sentence_case')
        ->and(SentenceCaseStep::rules())->toBe([])
        ->and(SentenceCaseStep::fromSettings([])->settings())->toBe([]);
});
