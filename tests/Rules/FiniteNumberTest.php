<?php

use Dashworthy\Loom\Rules\FiniteNumber;
use Illuminate\Support\Facades\Validator;

it('passes a finite number, and leaves anything that isn\'t numeric to other rules', function(mixed $value) {
    expect(Validator::make(['n' => $value], ['n' => [new FiniteNumber]])->passes())->toBeTrue();
})->with(['an int' => [5], 'text' => ['0.01'], 'a word' => ['lots']]);

it('fails numeric text PHP reads as INF', function(string $value) {
    expect(Validator::make(['n' => $value], ['n' => [new FiniteNumber]])->fails())->toBeTrue();
})->with(['positive' => ['1e999'], 'negative' => ['-1e999']]);
