<?php

use Dashworthy\ColumnMapping\Fields\FieldDefinition;
use Dashworthy\ColumnMapping\Fields\FieldType;
use Dashworthy\ColumnMapping\Mapper;
use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\RecipeJsonAdapter;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\SourceProblem;
use Dashworthy\ColumnMapping\SourceProblemReason;
use Dashworthy\ColumnMapping\Steps\DateFormat;
use Dashworthy\ColumnMapping\Steps\MapPair;
use Dashworthy\ColumnMapping\Steps\MapStep;
use Dashworthy\ColumnMapping\Steps\ParseDateStep;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Steps\TrimStep;
use Dashworthy\ColumnMapping\Steps\Unmatched;
use Dashworthy\ColumnMapping\Validation\RecipeRules;
use Illuminate\Support\Facades\Validator;

it('runs the README mapping and source-check examples as written', function() {
    $recipe = new Recipe(fields: [
        new FieldRecipe(
            targetKey: 'name',
            pieces: [new SourcePiece(sourceKey: 'First'), new TextPiece(text: ' '), new SourcePiece(sourceKey: 'Last')],
        ),
        new FieldRecipe(
            targetKey: 'starts_on',
            pieces: [new SourcePiece(sourceKey: 'Start')],
            steps: [new ParseDateStep(format: DateFormat::MonthDayYear)],
        ),
        new FieldRecipe(
            targetKey: 'status',
            pieces: [new SourcePiece(sourceKey: 'Status')],
            steps: [new MapStep(pairs: [new MapPair(from: 'Active', to: 'A')], unmatched: Unmatched::Fail)],
        ),
    ]);

    $mapper = new Mapper(recipe: $recipe);
    $mapped = $mapper->map(row: new Row(cells: ['First' => 'Ada', 'Last' => 'Lovelace', 'Start' => '03/05/2024', 'Status' => 'Gone']));

    expect($mapped->values['name'])->toBe('Ada Lovelace')
        ->and($mapped->values['starts_on'])->toEqual(new DateTimeImmutable('2024-03-05 00:00:00'))
        ->and($mapped->errors['status']->message)->toBe('"Gone" isn\'t in the list');

    $problems = $mapper->checkSources(availableSourceKeys: ['First', 'Start'], requiredKeys: ['name', 'country']);

    expect(array_map(fn(SourceProblem $problem) => [$problem->targetKey, $problem->sourceKey, $problem->reason], $problems))->toBe([
        ['name', 'Last', SourceProblemReason::Missing],
        ['status', 'Status', SourceProblemReason::Missing],
        ['country', null, SourceProblemReason::Unmapped],
    ]);
});

it('runs the README stored-recipe example as written', function() {
    $input = json_decode('{"fields": [{
        "target_key": "status",
        "label": "Status",
        "pieces": [{"type": "source", "source_key": "Status", "steps": [{"type": "trim"}]}],
        "steps": [{"type": "map", "unmatched": "fail", "pairs": [{"from": "Active", "to": "A"}]}],
        "drop_text_next_to_blank": false
    }]}', true);

    $rules = app(RecipeRules::class)->rules(
        targets: [new FieldDefinition(key: 'status', label: 'Status', type: FieldType::Text, required: true)],
        requireAllRequired: true,
        allowedStepTypes: [StepType::Trim, StepType::Map],
    );

    $json   = Validator::make(data: ['fields' => $input['fields']], rules: $rules)->validate();
    $recipe = new RecipeJsonAdapter()->toRecipe(json: $json);

    expect($recipe)->toEqual(new Recipe(fields: [new FieldRecipe(
        targetKey: 'status',
        pieces: [new SourcePiece(sourceKey: 'Status', steps: [new TrimStep])],
        steps: [new MapStep(pairs: [new MapPair(from: 'Active', to: 'A')], unmatched: Unmatched::Fail)],
        label: 'Status',
    )]));
});
