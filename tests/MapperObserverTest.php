<?php

use Dashworthy\ColumnMapping\Mapper;
use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\StepObserver;
use Dashworthy\ColumnMapping\Steps\DateFormat;
use Dashworthy\ColumnMapping\Steps\ParseDateStep;
use Dashworthy\ColumnMapping\Steps\Step;
use Dashworthy\ColumnMapping\Steps\StepFailed;
use Dashworthy\ColumnMapping\Steps\TrimStep;
use Dashworthy\ColumnMapping\Value;

final class RecordingObserver implements StepObserver
{
    /** @var list<array{string, Step, Value, ?Value, ?StepFailed}> */
    public array $calls = [];

    public function observed(string $targetKey, Step $step, Value $in, ?Value $out, ?StepFailed $failure): void
    {
        $this->calls[] = [$targetKey, $step, $in, $out, $failure];
    }
}

it('tells the observer about a failing step', function() {
    $step     = new ParseDateStep(DateFormat::YearMonthDay);
    $observer = new RecordingObserver;

    (new Mapper(new Recipe([new FieldRecipe('start', [new SourcePiece('start')], [$step])]), $observer))
        ->map(new Row(['start' => 'nope']));

    [$targetKey, $seenStep, $in, $out, $failure] = $observer->calls[0];

    expect($observer->calls)->toHaveCount(1)
        ->and($targetKey)->toBe('start')
        ->and($seenStep)->toBe($step)
        ->and($in->cell)->toBe('nope')
        ->and($out)->toBeNull()
        ->and($failure)->toBeInstanceOf(StepFailed::class);
});

it('tells the observer about every piece and field step in order', function() {
    $observer = new RecordingObserver;
    $field    = new FieldRecipe('name', [new SourcePiece('name', [new TrimStep])], [new TrimStep]);

    (new Mapper(new Recipe([$field]), $observer))->map(new Row(['name' => ' Ada ']));

    expect(array_map(fn(array $call) => [$call[2]->cell, $call[3]?->cell], $observer->calls))
        ->toBe([[' Ada ', 'Ada'], ['Ada', 'Ada']]);
});
