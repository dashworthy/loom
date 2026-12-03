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
`max_map_pairs` and `max_text_length`. A `RecipeValidator` resolved from the container enforces them.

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

$recipe = new Recipe([
    new FieldRecipe('name', [new SourcePiece('First'), new TextPiece(' '), new SourcePiece('Last')]),
    new FieldRecipe('starts_on', [new SourcePiece('Start')], [new ParseDateStep(DateFormat::MonthDayYear)]),
    new FieldRecipe('status', [new SourcePiece('Status')], [new MapStep([new MapPair('Active', 'A')], Unmatched::Fail)]),
]);

$mapper = new Mapper($recipe);
$mapped = $mapper->map(new Row(['First' => 'Ada', 'Last' => 'Lovelace', 'Start' => '03/05/2024', 'Status' => 'Gone']));

$mapped->values['name'];               // 'Ada Lovelace'
$mapped->values['starts_on'];          // DateTimeImmutable 2024-03-05
$mapped->errors['status']->message;    // '"Gone" isn't in the list'
```

Error messages never name the field. The caller adds its own label.

`Row::isBlank()` is true when every cell is null. Skip those rows, so a recipe's fixed text never turns an empty row
into a record.

## Checking sources before work starts

```php
$problems = $mapper->checkSources(['First', 'Start'], new RequiredKeys(['name', 'country']));
```

`checkSources()` gives one `SourceProblem` for each of these:

- **`Missing`**: a source the recipe uses isn't available and has no fallback. This applies to optional fields too.
  An if-blank text step, or an if-blank source step whose source is available, counts as a fallback.
- **`Unmapped`**: a required key has no field in the recipe.
- **`NoValue`**: a required key can't produce a value. A separator or label next to a missing column is not a value.

## Validating a recipe

```php
$violations = app(RecipeValidator::class)->validate($recipe, $catalogue, requireAllRequired: true, allowedStepTypes: [StepType::Trim]);
```

The validator checks the recipe against a list of `FieldDefinition`s, which come from any `ProvidesFieldCatalogue`.

- **Targets:** unknown and duplicate targets, fields with no pieces, and missing required fields (only when
  `requireAllRequired` is on).
- **Limits:** the counts in `Limits`.
- **Text:** empty or overlong text, source keys and labels.
- **Step settings:** map pairs, including duplicate from-values, and step types the caller doesn't allow.

Each `RecipeViolation` has a dotted path in the stored recipe's snake_case keys, such as
`fields.0.pieces.1.source_key`.

## Boundaries

The package may use Laravel. It never uses anything under `App\`, so it doesn't depend on the app's data model.
`tests/ArchTest.php` enforces this.

## Testing

```bash
composer test
```
