<?php

use Dashworthy\Loom\Rules\NonEmptyText;
use Illuminate\Support\Facades\Validator;

it('accepts text, including a lone space', function(string $text) {
    expect(Validator::make(data: ['text' => $text], rules: ['text' => [new NonEmptyText(maxLength: 10)]])->passes())->toBeTrue();
})->with(['a word' => ['Unit'], 'a lone space' => [' ']]);

it('rejects empty text, a missing value, non-text and text that is too long', function(array $data) {
    expect(Validator::make(data: $data, rules: ['text' => [new NonEmptyText(maxLength: 3)]])->fails())->toBeTrue();
})->with([
    'empty text'    => [['text' => '']],
    'missing'       => [[]],
    'a number'      => [['text' => 7]],
    'too long'      => [['text' => 'four']],
]);
