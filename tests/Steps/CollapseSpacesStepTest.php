<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\CollapseSpacesStep;

it('turns runs of spaces, tabs and non-breaking spaces into one space', function() {
    expect(new CollapseSpacesStep()->apply(new Value("12  Main\t\tSt\u{00A0}\u{00A0}North"), new Row([]))->value)->toBe('12 Main St North');
});

it('leaves numbers alone', function() {
    expect(new CollapseSpacesStep()->apply(new Value(7), new Row([]))->value)->toBe(7);
});

it('has no settings', function() {
    expect(CollapseSpacesStep::type())->toBe('collapse_spaces')
        ->and(CollapseSpacesStep::fromSettings([])->settings())->toBe([]);
});

it('declares no rules', function() {
    expect(CollapseSpacesStep::rules())->toBe([]);
});
