<?php

use Dashworthy\Loom\Support\Limits;

it('reads a limit from config', function() {
    config()->set('loom.limits.max_pieces', 3);

    expect(Limits::get('max_pieces'))->toBe(3);
});

it('falls back to the default when the limit is not configured', function() {
    config()->set('loom.limits', []);

    expect(Limits::get('max_text_length'))->toBe(255);
});

it('refuses a limit that does not exist', function() {
    Limits::get('max_everything');
})->throws(InvalidArgumentException::class, 'Unknown limit "max_everything"');
