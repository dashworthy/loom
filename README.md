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

`config/loom.php` holds three lists of step classes a stored pattern may use, `transforms`, `conversions` and `checks`
(every built-in step, listed in full, plus any you add), and `limits`: `max_fields`, `max_pieces`, `max_piece_steps`, `max_field_steps`, `max_map_pairs` and
`max_text_length`. `PatternRules` reads both.

## Patterns

A pattern is a list of **column patterns**, one per target key, in output order. Each column pattern:

1. evaluates its **pieces** in order. A piece is either a source column (`SourcePiece`) or fixed text (`TextPiece`).
2. runs each source piece's own transforms, conversions and checks on that piece's value.
3. joins the pieces. A lone source piece keeps its type. Anything else becomes text: floats lose trailing zeros,
   bools become `1` or `0`, dates become `Y-m-d`, and an Excel time of day becomes `H:i:s`.
4. runs the column's **transforms**, then its **conversions**, then its **checks** on the joined value.

The three kinds are kept in separate lists and always run in that order: tidy first, convert next, check last. The
first conversion or check that fails stops that column. The other columns still run. Each kind has its own table
under [Steps](#steps):

- [**Transforms**](#transforms) change a value and never fail: `trim`, `replace`, `split_take` and the like.
- [**Conversions**](#conversions) turn a value into another type or vocabulary, and fail when they can't:
  `parse_number`, `map`, `parse_date` and the like.
- [**Checks**](#checks) never change a value: they pass it, or fail the column. `require` and `matches`.

A blank value passes through every step except `require`, so only `require` can fail on blank.

Date, date-and-time and time parsing are strict, through Carbon: a date that doesn't exist (13/45), trailing or
partial input, or a two-digit year under a four-digit format fails.

A stored pattern always names one of the package's formats (`DateFormat`, `DateTimeFormat`, `TimeFormat`), so it
means the same thing whatever the locale or Carbon version. To pre-select one in a mapping editor, ask for the case
that matches how a locale writes it, from Carbon's locale formats:

```php
DateFormat::suggestFor('en_GB');      // DateFormat::DayMonthYear (DD/MM/YYYY)
DateTimeFormat::suggestFor('en');     // DateTimeFormat::MonthDayYear12Hour (MM/DD/YYYY H:MM AM)
TimeFormat::suggestFor('de');         // TimeFormat::TwentyFourHour (HH:MM)
DateFormat::suggestFor('de');         // null: none of the package's date formats is DD.MM.YYYY
```

You can add your own steps: see
[Writing your own step](#writing-your-own-step).

## Mapping a row

A vendor's row comes in with untidy names, a padded date, a status code you don't recognise, and a ZIP code that lost
its leading zero:

```php
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\TextKind;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Steps\Checks\MatchesStep;
use Dashworthy\Loom\Steps\Checks\RequireStep;
use Dashworthy\Loom\Steps\Conversions\MapStep;
use Dashworthy\Loom\Steps\Conversions\ParseDateStep;
use Dashworthy\Loom\Steps\Transforms\CollapseSpacesStep;
use Dashworthy\Loom\Steps\Transforms\KeepDigitsStep;
use Dashworthy\Loom\Steps\Transforms\PadStep;
use Dashworthy\Loom\Steps\Transforms\TitleCaseStep;
use Dashworthy\Loom\Steps\Transforms\TrimStep;

$pattern = new Pattern(fields: [
    new ColumnPattern(
        targetKey: 'name',
        pieces: [new SourcePiece(sourceKey: 'First'), new TextPiece(text: ' '), new SourcePiece(sourceKey: 'Last')],
        transforms: [new CollapseSpacesStep, new TrimStep, new TitleCaseStep],
        checks: [new RequireStep],
    ),
    new ColumnPattern(
        targetKey: 'starts_on',
        pieces: [new SourcePiece(sourceKey: 'Start')],
        transforms: [new TrimStep],
        conversions: [new ParseDateStep(format: DateFormat::MonthDayYear)],
    ),
    new ColumnPattern(
        targetKey: 'status',
        pieces: [new SourcePiece(sourceKey: 'Status')],
        conversions: [new MapStep(pairs: ['Active' => 'A', 'Inactive' => 'I'], unmatched: Unmatched::Fail)],
    ),
    new ColumnPattern(
        targetKey: 'zip',
        pieces: [new SourcePiece(sourceKey: 'Zip')],
        transforms: [new KeepDigitsStep, new PadStep(length: 5)],
        checks: [new MatchesStep(kind: TextKind::Digits, min: 5, max: 5)],
    ),
]);

$loom   = new Loom(pattern: $pattern);
$mapped = $loom->map(row: new Row(cells: [
    'First'  => 'ada',
    'Last'   => 'LOVELACE  ',
    'Start'  => ' 03/05/2024',
    'Status' => 'Gone',
    'Zip'    => '2139',
]));

$mapped->values['name'];                 // 'Ada Lovelace'
$mapped->values['starts_on'];            // a DateTimeImmutable for 2024-03-05
$mapped->values['zip'];                  // '02139'
$mapped->failed();                       // true
$mapped->errors['status']->stepType;     // 'map'
$mapped->errors['status']->message();    // '"Gone" isn't in the list'
```

What happened to each column:

| Column | Came in as | Transforms | Conversions | Checks | Result |
|---|---|---|---|---|---|
| `name` | `"ada"` + `" "` + `"LOVELACE  "` | collapse spaces, trim, title case → `"Ada Lovelace"` | | not blank ✓ | `"Ada Lovelace"` |
| `starts_on` | `" 03/05/2024"` | trim → `"03/05/2024"` | parse as MM/DD/YYYY → 2024-03-05 | | a date |
| `status` | `"Gone"` | | not in the map → **fails** | | error: `"Gone" isn't in the list` |
| `zip` | `"2139"` | keep digits, pad to 5 → `"02139"` | | five digits ✓ | `"02139"` |

The failed `status` column doesn't stop the others: every column is mapped, and every failure is reported, so one
pass over a row tells you everything wrong with it.

Error messages never name the field. The caller adds its own label.

### Errors

A column that fails gives a `FieldError` with the failing step's type, a `messageKey` (a translation key), the
`parameters` its message needs, and the `failedInput`:

| Step | `messageKey` | English message |
|---|---|---|
| `parse_date` | `loom::errors.not_a_date_in_format` | `"13/45/2024" isn't a MM/DD/YYYY date` |
| `parse_datetime` | `loom::errors.not_a_datetime_in_format` | `"13/45/2024 14:30" isn't a MM/DD/YYYY HH:MM date and time` |
| `parse_time` | `loom::errors.not_a_time_in_format` | `"25:99" isn't a HH:MM time` |
| `format_date` | `loom::errors.not_a_date` | `"soon" isn't a date` |
| `parse_number`, `format_number` | `loom::errors.not_a_number` | `"twelve" isn't a number` |
| `parse_boolean`, `format_boolean` | `loom::errors.not_a_boolean` | `"maybe" isn't yes or no` |
| `map` (unmatched: fail) | `loom::errors.not_in_list` | `"ZZ" isn't in the list` |
| `require` | `loom::errors.required` | `A value is required` |
| `matches` | `loom::errors.not_digits`, `not_letters`, `not_alphanumeric`, `not_email`, `too_short`, `too_long` | `"12a" must be digits only` |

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
{
    "fields": [
        {
            "target_key": "status",
            "label": "Status",
            "pieces": [
                {
                    "type": "source",
                    "source_key": "Status",
                    "transforms": [
                        {
                            "type": "trim"
                        }
                    ]
                }
            ],
            "transforms": [],
            "conversions": [
                {
                    "type": "map",
                    "unmatched": "fail",
                    "pairs": [
                        {
                            "from": "Active",
                            "to": "A"
                        }
                    ]
                }
            ],
            "checks": [
                {
                    "type": "require"
                }
            ],
            "drop_text_next_to_blank": false
        }
    ]
}
```

`PatternRules::for($pattern)->toArray()` gives Laravel validation rules for that JSON. It takes the pattern being
validated, so each step is checked by its own type's rules:

```php
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Validation\PatternRules;

$rules   = PatternRules::for($input)->toArray();
$json    = Validator::make(data: $input, rules: $rules)->validate();
$pattern = Pattern::fromArray(json: $json);
```

The rules check the pattern's own shape:

- **Structure:** every column has a unique `target_key` and at least one piece; piece and step types are known.
- **Limits:** the counts in `config/loom.php`.
- **Text:** empty or overlong text, source keys and labels. A lone space is a valid separator.
- **Step settings:** each step's `rules()`, such as a valid `date_format`, or a map with no repeated from-value.

What your app allows, you add as values, and the builder turns them into rules:

| Method | Adds |
|---|---|
| `at('pattern')` | the pattern sits under that key in the request; every rule and error path is prefixed with it |
| `targets(['name', 'email'])` | a column's target key must be one of these (`Rules\KnownTarget`) |
| `require(['name'])` | each of these must have a column (`Rules\RequiredTargets`), naming every one that's missing |
| `steps(['trim', 'map'])` | only these step types may be used here, whatever their kind |

Their messages are translatable under `loom::validation`.

Errors come back on dotted paths such as `fields.0.pieces.1.source_key`. `$pattern->toArray()` turns a `Pattern`
back into the same JSON (`Pattern` is `Arrayable`).

## Steps

Every built-in step with its settings, and what it does to a value. Steps come in three kinds:

- **Transforms** change a value and never fail.
- **Conversions** turn a value into another type or vocabulary, and fail when they can't.
- **Checks** never change a value: they pass it, or fail the column.

In a stored pattern each step goes in its kind's list (`transforms`, `conversions` or `checks`), on a column or on a
source piece. In the examples, text is in quotes, numbers and true/false are bare, a date is written as it would print, and
**fails** shows the error the column reports.

### Transforms

A transform takes a value and gives back a changed one, and it always succeeds: whatever it's given, it returns
something, even if that's blank. Use transforms to tidy and reshape values. They always run before a column's
conversions and checks, so those read the tidied value. Trim the spaces off a number before `parse_number` sees it, or split a full name before checking the
part you kept.

- **Contract:** `Transform::transform(Value $value, Row $row): Value`.
- **Never fails:** a transform must not throw `StepFailed`. An arch rule holds every built-in transform to that.
- **Values it doesn't apply to pass through:** text transforms leave a number or a date alone (`trim` returns `42`
  unchanged), and blank stays blank.

#### Fallbacks

##### `if_blank_source`

- **Does:** Uses another column when the value is blank.
- **Settings:** `source_key`
- **Fails when:** Never.

```json
{
    "type": "if_blank_source",
    "source_key": "Phone"
}
```

| Before | After | Why |
|---|---|---|
| blank (the row's `Phone` is `"555-0199"`) | `"555-0199"` | the mobile column is empty, so fall back to the landline |
| `"555-0101"` | `"555-0101"` | a mobile number is there, so it is kept |

##### `if_blank_text`

- **Does:** Uses fixed text when the value is blank.
- **Settings:** `text`
- **Fails when:** Never.

```json
{
    "type": "if_blank_text",
    "text": "Unknown"
}
```

| Before | After | Why |
|---|---|---|
| blank | `"Unknown"` | the vendor left the country empty, so fill in a default |
| `"Ada"` | `"Ada"` | a real value is never overwritten |

#### Text

##### `trim`

- **Does:** Removes spaces at both ends; blank if nothing is left.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "type": "trim"
}
```

| Before | After | Why |
|---|---|---|
| `"  Ada  "` | `"Ada"` | names copied from another system often carry stray spaces |
| `"   "` | blank | a cell holding only spaces counts as empty |
| `42` | `42` | numbers are not text, so they are left alone |

##### `collapse_spaces`

- **Does:** Turns runs of spaces, tabs and non-breaking spaces into one space.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "type": "collapse_spaces"
}
```

| Before | After | Why |
|---|---|---|
| `"12  Main    St"` | `"12 Main St"` | addresses typed by hand with double spaces |
| `"North⇥⇥Street"` (two tabs) | `"North Street"` | tabs pasted in from another spreadsheet |

##### `upper` and `lower`

- **Does:** Changes case.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "type": "upper"
}
```

| Step | Before | After | Why |
|---|---|---|---|
| `upper` | `"élan"` | `"ÉLAN"` | codes the other system expects in capitals |
| `lower` | `"ÉLAN"` | `"élan"` | emails or usernames compared in lower case |
| either | `42` | `42` | only text changes case |

##### `title_case`

- **Does:** Title-cases names and addresses: "ronald mcdonald" → "Ronald McDonald", "o'neal" → "O'Neal", "po box" → "PO Box".
- **Settings:** none
- **Fails when:** Never.

```json
{
    "type": "title_case"
}
```

| Before | After | Why |
|---|---|---|
| `"ada LOVELACE"` | `"Ada Lovelace"` | names typed in a mix of cases |
| `"ronald mcdonald"` | `"Ronald McDonald"` | Scottish and Irish surnames keep their inner capital |
| `"shaquille o'neal"` | `"Shaquille O'Neal"` | names with an apostrophe |
| `"mary-jane watson"` | `"Mary-Jane Watson"` | double-barrelled names |
| `"po box 12"` | `"PO Box 12"` | PO Box stays in capitals |

##### `replace`

- **Does:** Plain find and replace, never a regex; an empty `with` removes every match.
- **Settings:** `find`, `with` (default ""), `ignore_case`
- **Fails when:** Never.

```json
{
    "type": "replace",
    "find": " Ltd.",
    "with": "",
    "ignore_case": false
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| find `" Ltd."`, with `""` | `"ACME Ltd."` | `"ACME"` | drop a company suffix the target system does not want |
| find `"street"`, with `"St"`, ignore case | `"Main STREET"` | `"Main St"` | shorten street types however they are typed |
| find `"."`, with `"-"` | `"a.b.c"` | `"a-b-c"` | swap one separator for another |
| find `"N/A"`, with `""` | `"N/A"` | blank | a placeholder meaning "none" becomes a real blank |

Plain text only, never a regular expression.

##### `keep_digits`

- **Does:** Keeps only digits: "+1 (555) 010-0199" → "15550100199"; no digits gives blank.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "type": "keep_digits"
}
```

| Before | After | Why |
|---|---|---|
| `"+1 (555) 010-0199"` | `"15550100199"` | store phone numbers without spaces, brackets or dashes |
| `12345` | `"12345"` | a number becomes text, so leading zeros can be added after |
| `"none"` | blank | a cell with no digits counts as empty |

#### Shape

##### `split_take`

- **Does:** Splits on a delimiter and keeps one part: "Smith, John" with "," and part 2 → "John". A negative part counts from the end; a missing part gives blank.
- **Settings:** `delimiter`, `part`, `trim`
- **Fails when:** Never.

```json
{
    "type": "split_take",
    "delimiter": ",",
    "part": 2,
    "trim": true
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| `","`, part 2 | `"Smith, John"` | `"John"` | the vendor sends "Last, First" in one column: take the first name |
| `","`, part 1 | `"Smith, John"` | `"Smith"` | …and the last name from the same column |
| `"/"`, part -1 (last) | `"a/b/c"` | `"c"` | the last part of a path or category |
| `","`, part 2, trim off | `"Smith, John"` | `" John"` | keep the spaces when they matter |
| `","`, part 2 | `"Smith"` | blank | a row without the separator gives blank, not a wrong value |

##### `truncate`

- **Does:** Cuts to at most `length` characters.
- **Settings:** `length`
- **Fails when:** Never.

```json
{
    "type": "truncate",
    "length": 4
}
```

| Before | After | Why |
|---|---|---|
| `"Crème brûlée"` | `"Crèm"` | the target field holds 4 characters; accented letters count as one |
| `"Ada"` | `"Ada"` | shorter text is left as it is |

##### `pad`

- **Does:** Pads to a length, e.g. 42 → "00042".
- **Settings:** `length`, `with` (default "0"), `side`
- **Fails when:** Never.

```json
{
    "type": "pad",
    "length": 5,
    "with": "0",
    "side": "left"
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| length 5 | `42` | `"00042"` | Excel stripped the leading zeros from an ID |
| length 6, with `"."`, right | `"ab"` | `"ab...."` | fixed-width export files padded on the right |
| length 2 | `"12345"` | `"12345"` | text already long enough is not cut |

### Conversions

A conversion turns a value into a different type (text into a number, a date or true/false, or the other way round
for an export) or into a different vocabulary (`"Active"` into `"A"`). Unlike a transform, it can be handed something
it can't make sense of, like `"twelve"` for a number or `"13/45/2024"` for a date. When that happens it fails the
column, with a message naming the input, and the column's remaining conversions and its checks don't run. The other
columns still run.

- **Contract:** `Conversion::convert(Value $value, Row $row): Value`. It throws `StepFailed` with a translation key
  when it can't convert.
- **Blank passes through:** a blank value is returned as it is, so an empty cell isn't an error. Add `require` if it
  should be. The one exception is `parse_boolean` with `blank_is_false`, which turns blank into `false`.
- **Tidy first:** a column's transforms always run before its conversions, so `trim` and `collapse_spaces` clean the
  input `parse_date` reads.

#### Lists

##### `map`

- **Does:** Translates values through a list; unmatched ones are kept, blanked or failed.
- **Settings:** `pairs`, `unmatched`
- **Fails when:** `unmatched` is `fail` and the value isn't in the list.

```json
{
    "type": "map",
    "unmatched": "fail",
    "pairs": [
        {
            "from": "Active",
            "to": "A"
        },
        {
            "from": "Inactive",
            "to": "I"
        }
    ]
}
```

| Unmatched | Before | After | Why |
|---|---|---|---|
| any | `" active "` | `"A"` (ignores case and surrounding spaces) | vendor status words become your codes, however they are typed |
| `keep` | `"ZZ"` | `"ZZ"` | unknown values pass through for someone to review |
| `blank` | `"ZZ"` | blank | unknown values are dropped |
| `fail` | `"ZZ"` | **fails:** `"ZZ" isn't in the list` | unknown values stop the row, so nothing wrong is imported |
| any | blank | blank | an empty cell is not an error |

#### Numbers

##### `parse_number`

- **Does:** Reads text as a number: "1,234.50", "$12", "(45)", "12%" → 1234.5, 12, -45, 0.12.
- **Settings:** `decimal` ("." or ","), `strip_currency`
- **Fails when:** The text isn't a number, including a currency sign when `strip_currency` is off.

```json
{
    "type": "parse_number",
    "decimal": ".",
    "strip_currency": true
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| defaults | `"1,234.50"` | `1234.5` | amounts with thousands separators |
| defaults | `"$12"` | `12` | prices with a currency sign |
| defaults | `"(45)"` | `-45` | accounting format: brackets mean negative |
| defaults | `"12%"` | `0.12` | percentages become fractions |
| decimal `","` | `"1.234,50"` | `1234.5` | European files use a comma for decimals |
| strip currency off | `"$12"` | **fails:** `"$12" isn't a number` | refuse currency signs when the column must be plain numbers |
| defaults | `"twelve"` | **fails:** `"twelve" isn't a number` | a word where a number should be stops the row |

##### `format_number`

- **Does:** Writes a number as text with fixed decimals, e.g. 1234.5 → "1,234.50".
- **Settings:** `decimals`, `decimal`, `thousands`
- **Fails when:** The value isn't a number or numeric text.

```json
{
    "type": "format_number",
    "decimals": 2,
    "decimal": ".",
    "thousands": true
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| 2 decimals | `1234.5` | `"1234.50"` | money columns always show two decimals |
| 2 decimals, thousands | `1234.5` | `"1,234.50"` | readable amounts for people |
| 1 decimal, decimal `","`, thousands | `1234.5` | `"1.234,5"` | a European export |
| 0 decimals | `"42"` | `"42"` | numbers a database stored as text |
| any | `"lots"` | **fails:** `"lots" isn't a number` | text where a number should be stops the export row |

#### Yes and no

##### `parse_boolean`

- **Does:** Reads yes/no, y/n, true/false, 1/0 and x as true or false.
- **Settings:** `blank_is_false`
- **Fails when:** The value isn't one of those words.

```json
{
    "type": "parse_boolean",
    "blank_is_false": false
}
```

| Before | After | Why |
|---|---|---|
| `"Yes"`, `"y"`, `"TRUE"`, `"1"`, `"x"`, `1` | `true` | every common way of writing yes |
| `"No"`, `"n"`, `"false"`, `"0"`, `0` | `false` | every common way of writing no |
| blank | blank (or `false` with `blank_is_false`) | an unticked checkbox column exports as an empty cell |
| `"maybe"` | **fails:** `"maybe" isn't yes or no` | anything ambiguous stops the row |

##### `format_boolean`

- **Does:** Writes true or false as the text the other system expects, e.g. "Y" / "N".
- **Settings:** `true`, `false`
- **Fails when:** The value isn't true, false, 1 or 0.

```json
{
    "type": "format_boolean",
    "true": "Y",
    "false": "N"
}
```

| Before | After | Why |
|---|---|---|
| `true` or `1` | `"Y"` | the other system wants Y for yes |
| `false` or `"0"` | `"N"` | …and N for no |
| `"maybe"` | **fails:** `"maybe" isn't yes or no` | anything that is not yes or no stops the export row |

#### Dates and times

##### `parse_date`

- **Does:** Reads text as a date, in one of six formats.
- **Settings:** `date_format`
- **Fails when:** The text isn't a real date in that format (13/45, extra text, a two-digit year under a four-digit format), or it's an Excel time of day.

```json
{
    "type": "parse_date",
    "date_format": "d/m/Y"
}
```

| Format | Before | After | Why |
|---|---|---|---|
| `d/m/Y` | `"05/03/2024"` | 2024-03-05 (a date) | UK dates put the day first |
| `m/d/Y` | `"13/45/2024"` | **fails:** `"13/45/2024" isn't a MM/DD/YYYY date` | an impossible date is caught, not rolled over into 2025 |
| `m/d/Y` | `"03/05/24"` | **fails:** `"03/05/24" isn't a MM/DD/YYYY date` | a two-digit year is refused instead of guessed |
| any | a date cell | the same date | a cell Excel already stored as a date needs no parsing |

Formats: `m/d/y`, `m/d/Y`, `d/m/y`, `d/m/Y`, `Y-m-d`, `n/j/Y`.

##### `format_date`

- **Does:** Writes a date as text, in one of six formats.
- **Settings:** `date_format`
- **Fails when:** The value isn't a date, or `Y-m-d` / `Y-m-d H:i:s` text.

```json
{
    "type": "format_date",
    "date_format": "m/d/Y"
}
```

| Before | After | Why |
|---|---|---|
| 2024-03-05 (a date) | `"03/05/2024"` | write dates the way the other system reads them |
| `"2024-03-05 10:15:00"` (database text) | `"03/05/2024"` | dates straight from the database |
| `"soon"` | **fails:** `"soon" isn't a date` | text that is not a date stops the export row |

##### `parse_datetime`

- **Does:** Reads text as a date and time.
- **Settings:** `datetime_format`
- **Fails when:** The text isn't a real date and time in that format, or it's an Excel time of day.

```json
{
    "type": "parse_datetime",
    "datetime_format": "m/d/Y g:i A"
}
```

| Format | Before | After | Why |
|---|---|---|---|
| `m/d/Y g:i A` | `"03/05/2024 2:30 PM"` | 2024-03-05 14:30 | a US timestamp with AM/PM |
| `Y-m-d\TH:i:s` | `"2024-03-05T14:30:00"` | 2024-03-05 14:30 | an ISO timestamp from an API export |
| `m/d/Y H:i` | `"13/45/2024 14:30"` | **fails:** `"13/45/2024 14:30" isn't a MM/DD/YYYY HH:MM date and time` | an impossible date is caught |

Formats: `Y-m-d\TH:i:s`, `Y-m-d H:i:s`, `m/d/Y H:i`, `m/d/Y g:i A`, `d/m/Y H:i`.

##### `parse_time`

- **Does:** Reads text as a time of day, which joins as `H:i:s`.
- **Settings:** `time_format`
- **Fails when:** The text isn't a real time in that format (25:99).

```json
{
    "type": "parse_time",
    "time_format": "g:i A"
}
```

| Format | Before | After | Why |
|---|---|---|---|
| `g:i A` | `"2:30 PM"` | 14:30:00 (a time of day) | times written with AM/PM |
| `H:i:s` | `"14:30:05"` | 14:30:05 | 24-hour times with seconds |
| any | 2024-03-05 09:45 (a date and time) | 09:45:00 | keep only the time from a full timestamp |
| `H:i` | `"25:99"` | **fails:** `"25:99" isn't a HH:MM time` | an impossible time is caught |

Formats: `H:i`, `H:i:s`, `g:i A`, `g:i:s A`.

### Checks

A check looks at the value and either lets it through untouched or fails the column. It never returns a value, so it
can't change one. Checks run last, after the transforms and conversions, so they say what the finished value must look
like: that a column isn't empty, that a cleaned phone number has at least ten digits, or that the part kept from a
split is letters only. A check is
how a pattern catches a vendor changing their file's format, instead of importing the wrong values.

- **Contract:** `Check::check(Value $value, Row $row): void`. It throws `StepFailed` when the value doesn't pass.
- **Doesn't change anything:** whatever value reached the check carries on to the next step.
- **Blank:** only `require` fails on a blank value. `matches` lets blank through, so a column can be optional but must
  be well formed when it's filled in.

#### `require`

- **Does:** Passes the value through unchanged.
- **Settings:** none
- **Fails when:** The value is blank.

```json
{
    "type": "require"
}
```

| Before | After | Why |
|---|---|---|
| `"0"` | `"0"` | zero is a value, not blank |
| blank | **fails:** `A value is required` | a missing value stops the row with a clear message |

#### `matches`

- **Does:** Passes the value through unchanged.
- **Settings:** `kind` (digits, letters, alphanumeric, email), `min`, `max`
- **Fails when:** The value is the wrong kind, or shorter than `min` or longer than `max`.

```json
{
    "type": "matches",
    "kind": "digits",
    "min": 5,
    "max": 5
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| digits, exactly 5 | `"02139"` | `"02139"` | a US ZIP code is exactly five digits |
| digits, exactly 5 | `"9021"` | **fails:** `"9021" must be at least 5 characters` | a ZIP that lost its leading zero is caught |
| digits, exactly 5 | `"ABC12"` | **fails:** `"ABC12" must be digits only` | letters in a ZIP are caught |
| letters | `"Zoë"` | `"Zoë"` | accented letters count as letters |
| letters | `"Ada1"` | **fails:** `"Ada1" must be letters only` | a digit in a name is caught |
| alphanumeric | `"A-1"` | **fails:** `"A-1" must be letters and digits only` | codes must be letters and digits only |
| email | `"ada@"` | **fails:** `"ada@" isn't an email address` | a half-typed email is caught |
| any | blank | blank (put `require` first to reject blanks) | an empty optional column passes |


## Writing your own step

A step is a class that implements one of three contracts in `Dashworthy\Loom\Contracts`: `Transform` (changes a
value, never fails), `Conversion` (changes a value, may fail) or `Check` (never changes a value, may fail). Each
describes itself, so Loom can validate, store and load it like a built-in step. This one shouts the value, with a configurable number of exclamation marks, and
refuses to shout a question, so it's a `Conversion`:

```php
namespace App\Loom;

use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;

final readonly class ShoutStep implements Conversion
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

    public function convert(Value $value, Row $row): Value
    {
        if (str_contains($value->asText(), '?')) {
            throw new StepFailed(messageKey: 'shout::errors.question', parameters: ['input' => $value->asText()], input: $value->cell);
        }

        return new Value(mb_strtoupper($value->asText()) . str_repeat('!', $this->times));
    }
}
```

Publish the config (`php artisan vendor:publish --tag=loom-config`) and add it to the list for its kind in
`config/loom.php`:

```php
'conversions' => [
    MapStep::class,
    // … the other built-in conversions …
    ParseTimeStep::class,
    App\Loom\ShoutStep::class,
],
```

That's all. `PatternRules` now checks `{"type": "shout", "times": 9}` in a column's `conversions` against `max:5`
and reports `fields.0.conversions.0.times`, `Pattern::fromArray()` and `toArray()` load and save it, and a failure reports your own message through
`FieldError::message()`. Load a translation file for the `shout::` namespace in your app, or use any key your app
already translates. `tests/CustomStepTest.php` runs this exact step (`tests/Fixtures/ShoutStep.php`) through the whole cycle.

Two things to know:

- **Types are unique within a kind.** Two classes in the same list claiming the same `type()` fail as soon as patterns
  are loaded or validated.
- **The source check only knows the built-in fallbacks.** `checkSources()` treats `if_blank_source` and
  `if_blank_text` as fallbacks for a missing column. A custom step that supplies a fallback isn't counted.

## Saving patterns to the database

Store the pattern's JSON in a `json` column and let the package's cast turn it into a `Pattern` and back.

**Migration:**

```php
Schema::create('column_mappings', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->json('pattern');
    $table->timestamps();
});
```

**The cast:** the package ships `Dashworthy\Loom\Casts\AsPattern`. It stores a `Pattern` as its JSON and loads it
back, custom steps included, and leaves `null` alone.

**The model:**

```php
namespace App\Models;

use Dashworthy\Loom\Casts\AsPattern;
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

**A form request** that takes the mapping's name and its pattern, with your app's columns:

```php
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Foundation\Http\FormRequest;

final class StoreColumnMappingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],

            ...PatternRules::for($this->input('pattern'))
                ->at('pattern')
                ->targets(['name', 'email', 'starts_on'])
                ->require(['name', 'email'])
                ->toArray(),
        ];
    }
}
```

**Saving and loading:**

```php
$mapping = ColumnMapping::create([
    'name'    => $request->validated('name'),
    'pattern' => Pattern::fromArray(json: $request->validated('pattern')),
]);

$loom   = new Loom(pattern: ColumnMapping::find($mapping->id)->pattern);
$mapped = $loom->map(row: new Row(cells: $row));
```

The row in the database holds plain JSON, so it stays readable and can be queried with JSON operators. A custom step
appears in it under its own `type`.

## Testing

```bash
composer test
```
