# dashworthy/loom

A Laravel package that turns one source row into target values through a **pattern**. The same engine serves imports
(a vendor's spreadsheet row → our fields) and exports (a grid row → someone else's layout).

It knows nothing about the app's models, importers or grids. It takes plain PHP values in and gives plain PHP values
and errors back.

## Installation

Laravel discovers `LoomServiceProvider` automatically. Publish the config to register your own steps or change the
pattern limits:

```bash
php artisan vendor:publish --tag=loom-config
```

`config/loom.php` holds `steps`, the step classes a stored pattern may use (the built-in eight, listed in full, plus
any you add),
and `limits`: `max_fields`, `max_pieces`, `max_piece_steps`, `max_field_steps`, `max_map_pairs` and
`max_text_length`. `PatternRules` reads both.

## Patterns

A pattern is a list of **column patterns**, one per target key, in output order. Each column pattern:

1. evaluates its **pieces** in order. A piece is either a source column (`SourcePiece`) or fixed text (`TextPiece`).
2. runs each source piece's own steps on that piece's value.
3. joins the pieces. A lone source piece keeps its type. Anything else becomes text: floats lose trailing zeros,
   bools become `1` or `0`, dates become `Y-m-d`, and an Excel time of day becomes `H:i:s`.
4. runs the field's **steps** on the joined value.

The steps are `IfBlankSourceStep`, `IfBlankTextStep`, `TrimStep`, `UpperStep`, `LowerStep`, `ParseDateStep` (text →
date), `FormatDateStep` (date → text) and `MapStep` (a list of pairs; an unmatched value is kept, blanked or failed).
The first failing step stops that field. The other fields still run. You can add your own steps: see
[Writing your own step](#writing-your-own-step).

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

A column that fails gives a `FieldError` with the failing step's type, a `messageKey` (a translation key), the
`parameters` its message needs, and the `failedInput`:

| Step | `messageKey` | English message |
|---|---|---|
| `parse_date` | `loom::errors.not_a_date_in_format` | `"13/45/2024" isn't a MM/DD/YYYY date` |
| `format_date` | `loom::errors.not_a_date` | `"soon" isn't a date` |
| `map` (unmatched: fail) | `loom::errors.not_in_list` | `"ZZ" isn't in the list` |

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

A pattern is stored as JSON in snake_case keys:

```json
{"fields": [{
    "target_key": "status",
    "label": "Status",
    "pieces": [{"type": "source", "source_key": "Status", "steps": [{"type": "trim"}]}],
    "steps": [{"type": "map", "unmatched": "fail", "pairs": [{"from": "Active", "to": "A"}]}],
    "drop_text_next_to_blank": false
}]}
```

`PatternRules::rules($data)` gives Laravel validation rules for that JSON. It takes the data being validated, so each
step is checked by its own type's rules:

```php
use Dashworthy\Loom\Pattern\PatternJsonAdapter;
use Dashworthy\Loom\Validation\PatternRules;

$rules   = app(PatternRules::class)->rules(data: $input);
$json    = Validator::make(data: $input, rules: $rules)->validate();
$pattern = app(PatternJsonAdapter::class)->toPattern(json: $json);
```

The rules check the pattern's own shape:

- **Structure:** every column has a unique `target_key` and at least one piece; piece and step types are known.
- **Limits:** the counts in `config/loom.php`.
- **Text:** empty or overlong text, source keys and labels. A lone space is a valid separator.
- **Step settings:** each step's `rules()`, such as a valid `date_format`, or a map with no repeated from-value.

What your app allows is yours to add next to them: which target keys exist, and whether every required one must be
mapped. See the form request under [Saving patterns to the database](#saving-patterns-to-the-database).

Errors come back on dotted paths such as `fields.0.pieces.1.source_key`. `PatternJsonAdapter::toJson()` turns a
`Pattern` back into the same JSON.

## Writing your own step

A step is a class that implements `Dashworthy\Loom\Contracts\Step`. It describes itself, so Loom can validate, store
and load it like a built-in step. This one shouts the value, with a configurable number of exclamation marks, and
refuses to shout a question:

```php
namespace App\Loom;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;

final readonly class ShoutStep implements Step
{
    public function __construct(public int $times) {}

    // The name a stored pattern uses: {"type": "shout", "times": 2}
    public static function type(): string
    {
        return 'shout';
    }

    // Laravel rules for the step's settings, keyed relative to the step
    public static function rules(): array
    {
        return ['times' => ['required', 'integer', 'min:1', 'max:5']];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(times: (int)$settings['times']);
    }

    public function settings(): array
    {
        return ['times' => $this->times];
    }

    public function apply(Value $value, Row $row): Value
    {
        if (str_contains($value->asText(), '?')) {
            throw new StepFailed(messageKey: 'shout::errors.question', parameters: ['input' => $value->asText()], input: $value->cell);
        }

        return new Value(mb_strtoupper($value->asText()) . str_repeat('!', $this->times));
    }
}
```

Publish the config (`php artisan vendor:publish --tag=loom-config`) and add it to the list in `config/loom.php`:

```php
'steps' => [
    IfBlankSourceStep::class,
    IfBlankTextStep::class,
    TrimStep::class,
    UpperStep::class,
    LowerStep::class,
    ParseDateStep::class,
    FormatDateStep::class,
    MapStep::class,
    App\Loom\ShoutStep::class,
],
```

That's all. `PatternRules` now checks `{"type": "shout", "times": 9}` against `max:5` and reports
`fields.0.steps.1.times`, `PatternJsonAdapter` loads and saves it, and a failure reports your own message through
`FieldError::message()`. Load a translation file for the `shout::` namespace in your app, or use any key your app
already translates. `tests/CustomStepTest.php` runs this exact step (`tests/Fixtures/ShoutStep.php`) through the whole cycle.

Two things to know:

- **Types are unique.** Two classes in the list claiming the same `type()` fail as soon as patterns are loaded or
  validated.
- **The source check only knows the built-in fallbacks.** `checkSources()` treats `if_blank_source` and
  `if_blank_text` as fallbacks for a missing column. A custom step that supplies a fallback isn't counted.

## Saving patterns to the database

Store the pattern's JSON in a `json` column and let a cast turn it into a `Pattern` and back.

**Migration:**

```php
Schema::create('column_mappings', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->json('pattern');
    $table->timestamps();
});
```

**A cast that uses `PatternJsonAdapter`,** so custom steps are saved and loaded too:

```php
namespace App\Casts;

use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\PatternJsonAdapter;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

final class AsPattern implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Pattern
    {
        return $value === null
            ? null
            : app(PatternJsonAdapter::class)->toPattern(json: json_decode($value, true, flags: JSON_THROW_ON_ERROR));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null
            ? null
            : json_encode(app(PatternJsonAdapter::class)->toJson(pattern: $value), JSON_THROW_ON_ERROR);
    }
}
```

**The model:**

```php
namespace App\Models;

use App\Casts\AsPattern;
use Illuminate\Database\Eloquent\Model;

final class ColumnMapping extends Model
{
    protected $fillable = ['name', 'pattern'];

    protected function casts(): array
    {
        return ['pattern' => AsPattern::class];
    }
}
```

**A form request** that adds your app's rules (which target keys exist, which must be mapped) to the package's:

```php
use Closure;
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreColumnMappingRequest extends FormRequest
{
    private const array COLUMNS  = ['name', 'email', 'starts_on'];
    private const array REQUIRED = ['name', 'email'];

    public function rules(): array
    {
        $rules = app(PatternRules::class)->rules(data: $this->all());

        $rules['name']                  = ['required', 'string', 'max:255'];
        $rules['fields.*.target_key'][] = Rule::in(self::COLUMNS);
        $rules['fields'][]              = function (string $attribute, mixed $fields, Closure $fail) {
            $mapped = collect($fields)->pluck('target_key');

            collect(self::REQUIRED)->diff($mapped)->each(fn (string $key) => $fail("{$key} must be mapped"));
        };

        return $rules;
    }
}
```

Append to the package's rules rather than replacing them, so its limits and checks for `fields` stay in force.

**Saving and loading:**

```php
$mapping = ColumnMapping::create([
    'name'    => $request->validated('name'),
    'pattern' => app(PatternJsonAdapter::class)->toPattern(json: $request->safe()->only('fields')),
]);

$loom   = new Loom(pattern: ColumnMapping::find($mapping->id)->pattern);
$mapped = $loom->map(row: new Row(cells: $row));
```

The row in the database holds plain JSON, so it stays readable and can be queried with JSON operators. A custom step
appears in it under its own `type`.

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
