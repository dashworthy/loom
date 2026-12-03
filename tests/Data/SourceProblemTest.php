<?php

use Dashworthy\Loom\Data\SourceProblem;
use Dashworthy\Loom\Enums\SourceProblemReason;

it('names the column, the source it needs and why it is a problem', function() {
    $problem = new SourceProblem(targetKey: 'notes', sourceKey: 'Memo', reason: SourceProblemReason::Missing);

    expect($problem->targetKey)->toBe('notes')
        ->and($problem->sourceKey)->toBe('Memo')
        ->and($problem->reason)->toBe(SourceProblemReason::Missing);
});

it('has no source when the column itself is unmapped', function() {
    expect(new SourceProblem(targetKey: 'name', sourceKey: null, reason: SourceProblemReason::Unmapped)->sourceKey)->toBeNull();
});
