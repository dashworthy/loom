<?php

use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Row;
use Dashworthy\Loom\StepObserver;
use Dashworthy\Loom\Steps\DateFormat;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\Step;
use Dashworthy\Loom\Steps\StepFailed;
use Dashworthy\Loom\Steps\TrimStep;
use Dashworthy\Loom\Value;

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

    (new Loom(new Pattern([new ColumnPattern('start', [new SourcePiece('start')], [$step])]), $observer))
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
    $field    = new ColumnPattern('name', [new SourcePiece('name', [new TrimStep])], [new TrimStep]);

    (new Loom(new Pattern([$field]), $observer))->map(new Row(['name' => ' Ada ']));

    expect(array_map(fn(array $call) => [$call[2]->cell, $call[3]?->cell], $observer->calls))
        ->toBe([[' Ada ', 'Ada'], ['Ada', 'Ada']]);
});
