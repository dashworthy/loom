# dashworthy/loom

A Laravel package that turns one source row into target values through a **pattern**. The same engine serves imports
(a vendor's spreadsheet row → our fields) and exports (a grid row → someone else's layout).

It knows nothing about the app's models, importers or grids. It takes plain PHP values in and gives plain PHP values
and errors back.

## Installation

Laravel discovers `LoomServiceProvider` automatically. Publish the config to change the pattern limits:

```bash
php artisan vendor:publish --tag=loom-config
```

`config/loom.php` holds `limits`: `max_fields`, `max_pieces`, `max_piece_steps`, `max_field_steps`,
`max_map_pairs` and `max_text_length`. `PatternRules` reads them.

## Patterns

A pattern is a list of **column patterns**, one per target key, in output order. Each column pattern:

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
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\ParseDateStep;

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
        steps: [new MapStep(pairs: ['Active' => 'A'], unmatched: Unmatched::Fail)],
    ),
]);

$loom = new Loom(pattern: $pattern);
$mapped = $loom->map(row: new Row(cells: ['First' => 'Ada', 'Last' => 'Lovelace', 'Start' => '03/05/2024', 'Status' => 'Gone']));

$mapped->values['name'];               // 'Ada Lovelace'
$mapped->values['starts_on'];          // DateTimeImmutable 2024-03-05
$mapped->errors['status']->message();    // '"Gone" isn't in the list'
```

Error messages never name the field. The caller adds its own label.

### Errors

A column that fails gives a `FieldError` with a `code`, the `parameters` its message needs, and the `failedInput`:

| Code | When | English message |
|---|---|---|
| `FieldErrorCode::NotADateInFormat` | `ParseDateStep` can't read the text in its format | `"13/45/2024" isn't a MM/DD/YYYY date` |
| `FieldErrorCode::NotADate` | `FormatDateStep` is given something that isn't a date | `"soon" isn't a date` |
| `FieldErrorCode::NotInList` | `MapStep` with `Unmatched::Fail` finds no match | `"ZZ" isn't in the list` |

`message(locale: 'fr')` translates when called, using the current locale when none is given. Publish the
translations to change the wording or add a language:

```bash
php artisan vendor:publish --tag=loom-translations
```

`Row::isBlank()` is true when every cell is null. Skip those rows, so a pattern's fixed text never turns an empty row
into a record.

## Checking sources before work starts

```php
$problems = $loom->checkSources(availableSourceKeys: ['First', 'Start'], requiredKeys: ['name', 'country']);
```

`checkSources()` gives one `SourceProblem` for each of these:

- **`Missing`**: a source the pattern uses isn't available and has no fallback. This applies to optional fields too.
  An if-blank text step, or an if-blank source step whose source is available, counts as a fallback.
- **`Unmapped`**: a required key has no field in the pattern.
- **`NoValue`**: a required key can't produce a value. A separator or label next to a missing column is not a value.

## Stored patterns: validating and loading

A pattern is stored as JSON in the stored pattern's snake_case keys:

```json
{"fields": [{
    "target_key": "status",
    "label": "Status",
    "pieces": [{"type": "source", "source_key": "Status", "steps": [{"type": "trim"}]}],
    "steps": [{"type": "map", "unmatched": "fail", "pairs": [{"from": "Active", "to": "A"}]}],
    "drop_text_next_to_blank": false
}]}
```

`PatternRules` gives Laravel validation rules for that JSON. Use them in a form request or with `Validator::make()`:

```php
use Dashworthy\Loom\Enums\StepType;
use Dashworthy\Loom\Pattern\PatternJsonAdapter;
use Dashworthy\Loom\Validation\PatternRules;

$rules = app(PatternRules::class)->rules(
    targets: $fields,                         // list<FieldDefinition>: key, label, required
    requireAllRequired: true,                 // Active mappings; a Draft passes false
    allowedStepTypes: [StepType::Trim, StepType::Map],
);

$json   = Validator::make(data: ['fields' => $input['fields']], rules: $rules)->validate();
$pattern = new PatternJsonAdapter()->toPattern(json: $json);
```

The rules check:

- **Targets:** unknown or duplicate target keys, fields with no pieces, and missing required fields (only when
  `requireAllRequired` is on).
- **Limits:** the counts in `config/loom.php`.
- **Text:** empty or overlong text, source keys and labels. A lone space is a valid separator.
- **Step settings:** step and date-format types, steps the caller doesn't allow, and map pairs. That includes
  duplicate from-values, compared the way the map matches: ignoring case and surrounding whitespace.

Errors come back on dotted paths such as `fields.0.pieces.1.source_key`. `PatternJsonAdapter::toJson()` turns a
`Pattern` back into the same JSON.

## Boundaries

The package may use Laravel. It never uses anything under `App\`, so it doesn't depend on the app's data model.
`tests/ArchTest.php` enforces this.

Classes live by kind, and the same file enforces that with `dashworthy/pest-plugin-arch-rails`:

| Directory | Holds only |
|---|---|
| `Contracts/` | interfaces (and every interface lives here) |
| `Enums/` | enums (and every enum lives here) |
| `Exceptions/` | exceptions (and every exception lives here) |
| `Data/` | readonly data classes |
| `Rules/` | Laravel validation rules |
| `Steps/` | `Step` implementations, each named `…Step` |
| `Pattern/`, `Support/`, `Validation/` | the pattern classes, internal helpers, and `PatternRules` |

`Loom` and `LoomServiceProvider` are the only classes at the root.

Every class except interfaces and enums has a test at the mirrored path under `tests/`: `src/Data/Value.php` is
tested by `tests/Data/ValueTest.php`. The same file enforces it with the plugin's `toHaveTests()`.

## Testing

```bash
composer test
```
