<?php

use Dashworthy\Loom\Fields\FieldDefinition;
use Dashworthy\Loom\Fields\FieldType;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\PatternJsonAdapter;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Row;
use Dashworthy\Loom\SourceProblem;
use Dashworthy\Loom\SourceProblemReason;
use Dashworthy\Loom\Steps\DateFormat;
use Dashworthy\Loom\Steps\MapPair;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\StepType;
use Dashworthy\Loom\Steps\TrimStep;
use Dashworthy\Loom\Steps\Unmatched;
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Support\Facades\Validator;

it('runs the README mapping and source-check examples as written', function() {
    $pattern = new Pattern(fields: [
        new ColumnPattern(
            targetKey: 'name',
            pieces: [new SourcePiece(sourceKey: 'First'), new TextPiece(text: ' '), new SourcePiece(sourceKey: 'Last')],
        ),
        new ColumnPattern(
            targetKey: 'starts_on',
            pieces: [new SourcePiece(sourceKey: 'Start')],
            steps: [new ParseDateStep(format: DateFormat::MonthDayYear)],
        ),
        new ColumnPattern(
            targetKey: 'status',
            pieces: [new SourcePiece(sourceKey: 'Status')],
            steps: [new MapStep(pairs: [new MapPair(from: 'Active', to: 'A')], unmatched: Unmatched::Fail)],
        ),
    ]);

    $loom   = new Loom(pattern: $pattern);
    $mapped = $loom->map(row: new Row(cells: ['First' => 'Ada', 'Last' => 'Lovelace', 'Start' => '03/05/2024', 'Status' => 'Gone']));

    expect($mapped->values['name'])->toBe('Ada Lovelace')
        ->and($mapped->values['starts_on'])->toEqual(new DateTimeImmutable('2024-03-05 00:00:00'))
        ->and($mapped->errors['status']->message)->toBe('"Gone" isn\'t in the list');

    $problems = $loom->checkSources(availableSourceKeys: ['First', 'Start'], requiredKeys: ['name', 'country']);

    expect(array_map(fn(SourceProblem $problem) => [$problem->targetKey, $problem->sourceKey, $problem->reason], $problems))->toBe([
        ['name', 'Last', SourceProblemReason::Missing],
        ['status', 'Status', SourceProblemReason::Missing],
        ['country', null, SourceProblemReason::Unmapped],
    ]);
});

it('runs the README stored-pattern example as written', function() {
    $input = json_decode('{"fields": [{
        "target_key": "status",
        "label": "Status",
        "pieces": [{"type": "source", "source_key": "Status", "steps": [{"type": "trim"}]}],
        "steps": [{"type": "map", "unmatched": "fail", "pairs": [{"from": "Active", "to": "A"}]}],
        "drop_text_next_to_blank": false
    }]}', true);

    $rules = app(PatternRules::class)->rules(
        targets: [new FieldDefinition(key: 'status', label: 'Status', type: FieldType::Text, required: true)],
        requireAllRequired: true,
        allowedStepTypes: [StepType::Trim, StepType::Map],
    );

    $json    = Validator::make(data: ['fields' => $input['fields']], rules: $rules)->validate();
    $pattern = new PatternJsonAdapter()->toPattern(json: $json);

    expect($pattern)->toEqual(new Pattern(fields: [new ColumnPattern(
        targetKey: 'status',
        pieces: [new SourcePiece(sourceKey: 'Status', steps: [new TrimStep])],
        steps: [new MapStep(pairs: [new MapPair(from: 'Active', to: 'A')], unmatched: Unmatched::Fail)],
        label: 'Status',
    )]));
});
