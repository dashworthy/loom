<?php

use Dashworthy\Loom\Pattern\TextPiece;

it('keeps its text exactly, spaces included', function() {
    expect(new TextPiece(text: ' Unit ')->text)->toBe(' Unit ');
});
