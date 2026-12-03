# dashworthy/column-mapping

A Laravel package that turns one source row into target values through a **recipe**. The same engine serves imports
(a vendor's spreadsheet row → our fields) and exports (a grid row → someone else's layout).

It knows nothing about the app's models, importers or grids. It takes plain PHP values in and gives plain PHP values
and errors back.

## Installation

Laravel discovers `ColumnMappingServiceProvider` automatically. Publish the config to change the recipe limits:

```bash
php artisan vendor:publish --tag=column-mapping-config
```

`config/column-mapping.php` holds `limits`: `max_fields`, `max_pieces`, `max_piece_steps`, `max_field_steps`,
`max_map_pairs` and `max_text_length`. `RecipeRules` reads them.

## Recipes

A recipe is a list of **field recipes**, one per target key, in output order. Each field recipe:

1. evaluates its **pieces** in order. A piece is either a source column (`SourcePiece`) or fixed text (`TextPiece`).
2. runs each source piece's own steps on that piece's value.
3. joins the pieces. A lone source piece keeps its type. Anything else becomes text: floats lose trailing zeros,
   bools become `1` or `0`, dates become `Y-m-d`, and an Excel time of day becomes `H:i:s`.
4. runs the field's **steps** on the joined value.

The steps are `IfBlankSourceStep`, `IfBlankTextStep`, `TrimStep`, `UpperStep`, `LowerStep`, `ParseDateStep` (text →
date), `FormatDateStep` (date → text) and `MapStep` (a list of pairs; an unmatched value is kept, blanked or failed).
The first failing step stops that field. The other fields still run.

## Mapping a row

```php
use Dashworthy\ColumnMapping\Mapper;
use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Steps\DateFormat;
use Dashworthy\ColumnMapping\Steps\MapPair;
use Dashworthy\ColumnMapping\Steps\MapStep;
use Dashworthy\ColumnMapping\Steps\ParseDateStep;
use Dashworthy\ColumnMapping\Steps\Unmatched;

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

$mapped->values['name'];               // 'Ada Lovelace'
$mapped->values['starts_on'];          // DateTimeImmutable 2024-03-05
$mapped->errors['status']->message;    // '"Gone" isn't in the list'
```

Error messages never name the field. The caller adds its own label.

`Row::isBlank()` is true when every cell is null. Skip those rows, so a recipe's fixed text never turns an empty row
into a record.

## Checking sources before work starts

```php
$problems = $mapper->checkSources(availableSourceKeys: ['First', 'Start'], requiredKeys: ['name', 'country']);
```

`checkSources()` gives one `SourceProblem` for each of these:

- **`Missing`**: a source the recipe uses isn't available and has no fallback. This applies to optional fields too.
  An if-blank text step, or an if-blank source step whose source is available, counts as a fallback.
- **`Unmapped`**: a required key has no field in the recipe.
- **`NoValue`**: a required key can't produce a value. A separator or label next to a missing column is not a value.

## Stored recipes: validating and loading

A recipe is stored as JSON in the stored recipe's snake_case keys:

```json
{"fields": [{
    "target_key": "status",
    "label": "Status",
    "pieces": [{"type": "source", "source_key": "Status", "steps": [{"type": "trim"}]}],
    "steps": [{"type": "map", "unmatched": "fail", "pairs": [{"from": "Active", "to": "A"}]}],
    "drop_text_next_to_blank": false
}]}
```

`RecipeRules` gives Laravel validation rules for that JSON. Use them in a form request or with `Validator::make()`:

```php
use Dashworthy\ColumnMapping\Recipe\RecipeJsonAdapter;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Validation\RecipeRules;

$rules = app(RecipeRules::class)->rules(
    targets: $importer->fieldCatalogue(),     // list<FieldDefinition>, from any ProvidesFieldCatalogue
    requireAllRequired: true,                 // Active mappings; a Draft passes false
    allowedStepTypes: [StepType::Trim, StepType::Map],
);

$json   = Validator::make(data: ['fields' => $input['fields']], rules: $rules)->validate();
$recipe = new RecipeJsonAdapter()->toRecipe(json: $json);
```

The rules check:

- **Targets:** unknown or duplicate target keys, fields with no pieces, and missing required fields (only when
  `requireAllRequired` is on).
- **Limits:** the counts in `config/column-mapping.php`.
- **Text:** empty or overlong text, source keys and labels. A lone space is a valid separator.
- **Step settings:** step and date-format types, steps the caller doesn't allow, and map pairs. That includes
  duplicate from-values, compared the way the map matches: ignoring case and surrounding whitespace.

Errors come back on dotted paths such as `fields.0.pieces.1.source_key`. `RecipeJsonAdapter::toJson()` turns a
`Recipe` back into the same JSON.

## Boundaries

The package may use Laravel. It never uses anything under `App\`, so it doesn't depend on the app's data model.
`tests/ArchTest.php` enforces this.

## Testing

```bash
composer test
```
