# dashworthy/loom

A Laravel package that turns one source row into target values through a **pattern**. The same engine serves imports
(a vendor's spreadsheet row → our fields) and exports (a grid row → someone else's layout).

It knows nothing about the app's models, importers or grids. It takes plain PHP values in and gives plain PHP values
and errors back.

## Contents

- [Installation](#installation)
- [Patterns](#patterns)
- [Mapping a row](#mapping-a-row)
    - [Errors](#errors)
- [Checking sources before work starts](#checking-sources-before-work-starts)
- [Stored patterns: validating and loading](#stored-patterns-validating-and-loading)
- [Steps](#steps)
    - [`if_blank_source`](#if_blank_source)
    - [`if_blank_text`](#if_blank_text)
    - [`trim`](#trim)
    - [`collapse_spaces`](#collapse_spaces)
    - [`upper`](#upper)
    - [`lower`](#lower)
    - [`title_case`](#title_case)
    - [`replace`](#replace)
    - [`keep_digits`](#keep_digits)
    - [`split_take`](#split_take)
    - [`truncate`](#truncate)
    - [`pad`](#pad)
    - [`map`](#map)
    - [`one_of`](#one_of)
    - [`parse_number`](#parse_number)
    - [`format_number`](#format_number)
    - [`format_currency`](#format_currency)
    - [`parse_boolean`](#parse_boolean)
    - [`format_boolean`](#format_boolean)
    - [`if_bool`](#if_bool)
    - [`parse_date`](#parse_date)
    - [`format_date`](#format_date)
    - [`parse_datetime`](#parse_datetime)
    - [`parse_time`](#parse_time)
    - [`require`](#require)
    - [`matches`](#matches)
- [Writing your own step](#writing-your-own-step)
- [Testing](#testing)

## Installation

Loom needs PHP 8.4 with the `intl` extension, and Laravel 12 or 13.

Laravel discovers `LoomServiceProvider` automatically. Publish the config to register your own steps, or change the pattern limits:

```bash
php artisan vendor:publish --tag=loom-config
```

`config/loom.php` holds `steps`, the classes a stored pattern may use (every built-in one, listed in full, plus any
you add), and `limits`: `max_fields`, `max_pieces`, `max_piece_steps`, `max_field_steps`, `max_map_pairs` and
`max_text_length`. `PatternRules` reads both.

## Patterns

A pattern is a list of **column patterns**, one per target key, in output order. Each column pattern:

1. evaluates its **pieces** in order. A piece is either a source column (`SourcePiece`) or fixed text (`TextPiece`).
2. runs each source piece's own **flow** on that piece's value.
3. joins the pieces. A lone source piece keeps its type. Anything else becomes text: floats lose trailing zeros,
   bools become `1` or `0`, dates become `Y-m-d`, and an Excel time of day becomes `H:i:s`.
4. runs the column's **flow** on the joined value.

A flow is an ordered list of [**steps**](#steps), and they run in the order you write them. A step takes a value and
gives one back: changed (`trim`), converted to another type (`parse_number`), or untouched after passing a check
(`require`). The first step that fails stops that column. The other columns still run.

Because you choose the order, you can tidy before converting, check before or after a map, or change a value after
checking it:

```json
"flow": [
    {"step": "trim"},
    {"step": "map", "pairs": [{"from": "Active", "to": "A"}, {"from": "Inactive", "to": "I"}]},
    {"step": "one_of", "values": ["A", "I"]}
]
```

A blank value passes through every step except `require` (and `parse_boolean` with `blank_is_false`), so only
`require` can fail on blank.

In the examples under each step, text is in quotes, numbers and true/false are bare, a date is written as it would
print, and **fails** shows the error the column reports.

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

You can add your own: see [Writing your own step](#writing-your-own-step).

## Mapping a row

A vendor's row comes in with untidy names, a padded date, a status code you don't recognise, and a ZIP code that lost
its leading zero:

```php
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\TextKind;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Steps\CollapseSpacesStep;
use Dashworthy\Loom\Steps\KeepDigitsStep;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\MatchesStep;
use Dashworthy\Loom\Steps\OneOfStep;
use Dashworthy\Loom\Steps\PadStep;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\RequireStep;
use Dashworthy\Loom\Steps\TitleCaseStep;
use Dashworthy\Loom\Steps\TrimStep;

$pattern = new Pattern(fields: [
    new ColumnPattern(
        targetKey: 'name',
        pieces: [new SourcePiece(sourceKey: 'First'), new TextPiece(text: ' '), new SourcePiece(sourceKey: 'Last')],
        flow: [new CollapseSpacesStep, new TrimStep, new RequireStep, new TitleCaseStep],
    ),
    new ColumnPattern(
        targetKey: 'starts_on',
        pieces: [new SourcePiece(sourceKey: 'Start')],
        flow: [new TrimStep, new ParseDateStep(format: DateFormat::MonthDayYear)],
    ),
    new ColumnPattern(
        targetKey: 'status',
        pieces: [new SourcePiece(sourceKey: 'Status')],
        flow: [new MapStep(pairs: ['Active' => 'A', 'Inactive' => 'I']), new OneOfStep(values: ['A', 'I'])],
    ),
    new ColumnPattern(
        targetKey: 'zip',
        pieces: [new SourcePiece(sourceKey: 'Zip')],
        flow: [new KeepDigitsStep, new PadStep(length: 5), new MatchesStep(kind: TextKind::Digits, min: 5, max: 5)],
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
$mapped->errors['status']->stepType;     // 'one_of'
$mapped->errors['status']->message();    // '"Gone" isn't in the list'
```

What happened to each column:

| Column | Came in as | Flow, in order | Result |
|---|---|---|---|
| `name` | `"ada"` + `" "` + `"LOVELACE  "` | collapse spaces, trim → `"ada LOVELACE"`; not blank ✓; title case | `"Ada Lovelace"` |
| `starts_on` | `" 03/05/2024"` | trim → `"03/05/2024"`; parse as MM/DD/YYYY | a date |
| `status` | `"Gone"` | map: no pair, so `"Gone"` is kept; one of A, I → **fails** | error: `"Gone" isn't in the list` |
| `zip` | `"2139"` | keep digits; pad to 5 → `"02139"`; five digits ✓ | `"02139"` |

The failed `status` column doesn't stop the others: every column is mapped, and every failure is reported, so one
pass over a row tells you everything wrong with it.

Error messages never name the field. The caller adds its own label.

### Errors

A column that fails gives a `FieldError` with the type of the step that failed (`stepType`), a `messageKey` (a translation key), the
`parameters` its message needs, and the `failedInput`:

| Step | `messageKey` | English message |
|---|---|---|
| `parse_date` | `loom::errors.not_a_date_in_format` | `"13/45/2024" isn't a MM/DD/YYYY date` |
| `parse_datetime` | `loom::errors.not_a_datetime_in_format` | `"13/45/2024 14:30" isn't a MM/DD/YYYY HH:MM date and time` |
| `parse_time` | `loom::errors.not_a_time_in_format` | `"25:99" isn't a HH:MM time` |
| `format_date` | `loom::errors.not_a_date` | `"soon" isn't a date` |
| `parse_number`, `format_number`, `format_currency` | `loom::errors.not_a_number` | `"twelve" isn't a number` |
| `parse_boolean`, `format_boolean` | `loom::errors.not_a_boolean` | `"maybe" isn't yes or no` |
| `one_of` | `loom::errors.not_in_list` | `"ZZ" isn't in the list` |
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
  An `if_blank_text` step, or an `if_blank_source` step whose source is available, counts as a fallback.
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
                    "flow": [
                        {
                            "step": "trim"
                        }
                    ]
                }
            ],
            "flow": [
                {
                    "step": "map",
                    "pairs": [
                        {
                            "from": "Active",
                            "to": "A"
                        }
                    ]
                },
                {
                    "step": "one_of",
                    "values": ["A"]
                }
            ],
            "drop_text_next_to_blank": false
        }
    ]
}
```

`PatternRules::for($pattern)->toArray()` gives Laravel validation rules for that JSON. It takes the pattern being
validated, so each step is validated by its own rules:

```php
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Validation\PatternRules;

$rules   = PatternRules::for($input)->toArray();
$json    = Validator::make(data: $input, rules: $rules)->validate();
$pattern = Pattern::fromArray(json: $json);
```

The rules check the pattern's own shape:

- **Structure:** every column has a unique `target_key` and at least one piece; every piece type and every flow entry's
  `step` is known.
- **Limits:** the counts in `config/loom.php`.
- **Text:** empty or overlong text, source keys and labels. A lone space is a valid separator.
- **Settings:** each one's own `rules()`, such as a valid `date_format`, or a map with no repeated from-value.

What your app allows, you add as values, and the builder turns them into rules:

| Method | Adds |
|---|---|
| `at('pattern')` | the pattern sits under that key in the request; every rule and error path is prefixed with it |
| `targets(['name', 'email'])` | a column's target key must be one of these (`Rules\KnownTarget`) |
| `require(['name'])` | each of these must have a column (`Rules\RequiredTargets`), naming every one that's missing |
| `steps(['trim', 'map'])` | only these step types may be used here |

Their messages are translatable under `loom::validation`.

Errors come back on dotted paths such as `fields.0.pieces.1.source_key`. `$pattern->toArray()` turns a `Pattern`
back into the same JSON (`Pattern` is `Arrayable`).

## Steps

A step takes a value and gives one back. Some change it, some convert it to another type, and some only check it and
fail the column when it's wrong. Each column and source piece runs its own steps in the order its flow lists them, so
`trim` before `parse_number` hands the parser a clean value, and `one_of` after `map` catches anything the map didn't
translate.

- **Contract:** `Step::apply(Value $value, Row $row): Value`. A step that can't use its value throws `StepFailed`
  with a translation key, and the column stops there.
- **Values it doesn't apply to pass through:** text steps leave a number or a date alone (`trim` returns `42`
  unchanged), and blank stays blank. Only `require`, and `parse_boolean` with `blank_is_false`, act on blank.

### `if_blank_source`

- **Does:** Uses another column when the value is blank.
- **Settings:** `source_key`
- **Fails when:** Never.

```json
{
    "step": "if_blank_source",
    "source_key": "Phone"
}
```

| Before | After | Why |
|---|---|---|
| blank (the row's `Phone` is `"555-0199"`) | `"555-0199"` | the mobile column is empty, so fall back to the landline |
| `"555-0101"` | `"555-0101"` | a mobile number is there, so it is kept |

### `if_blank_text`

- **Does:** Uses fixed text when the value is blank.
- **Settings:** `text`
- **Fails when:** Never.

```json
{
    "step": "if_blank_text",
    "text": "Unknown"
}
```

| Before | After | Why |
|---|---|---|
| blank | `"Unknown"` | the vendor left the country empty, so fill in a default |
| `"Ada"` | `"Ada"` | a real value is never overwritten |

### `trim`

- **Does:** Removes spaces at both ends; blank if nothing is left.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "step": "trim"
}
```

| Before | After | Why |
|---|---|---|
| `"  Ada  "` | `"Ada"` | names copied from another system often carry stray spaces |
| `"   "` | blank | a cell holding only spaces counts as empty |
| `42` | `42` | numbers are not text, so they are left alone |

### `collapse_spaces`

- **Does:** Turns runs of spaces, tabs and non-breaking spaces into one space.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "step": "collapse_spaces"
}
```

| Before | After | Why |
|---|---|---|
| `"12  Main    St"` | `"12 Main St"` | addresses typed by hand with double spaces |
| `"North⇥⇥Street"` (two tabs) | `"North Street"` | tabs pasted in from another spreadsheet |

### `upper`

- **Does:** Changes text to upper case.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "step": "upper"
}
```

| Before | After | Why |
|---|---|---|
| `"élan"` | `"ÉLAN"` | codes the other system expects in capitals |
| `42` | `42` | only text changes case |

### `lower`

- **Does:** Changes text to lower case.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "step": "lower"
}
```

| Before | After | Why |
|---|---|---|
| `"ÉLAN"` | `"élan"` | emails or usernames compared in lower case |
| `42` | `42` | only text changes case |

### `title_case`

- **Does:** Title-cases names and addresses: "ronald mcdonald" → "Ronald McDonald", "o'neal" → "O'Neal", "po box" → "PO Box".
- **Settings:** none
- **Fails when:** Never.

```json
{
    "step": "title_case"
}
```

| Before | After | Why |
|---|---|---|
| `"ada LOVELACE"` | `"Ada Lovelace"` | names typed in a mix of cases |
| `"ronald mcdonald"` | `"Ronald McDonald"` | Scottish and Irish surnames keep their inner capital |
| `"shaquille o'neal"` | `"Shaquille O'Neal"` | names with an apostrophe |
| `"mary-jane watson"` | `"Mary-Jane Watson"` | double-barrelled names |
| `"po box 12"` | `"PO Box 12"` | PO Box stays in capitals |

### `replace`

- **Does:** Plain find and replace, never a regex; an empty `with` removes every match.
- **Settings:** `find`, `with` (default ""), `ignore_case`
- **Fails when:** Never.

```json
{
    "step": "replace",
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

### `keep_digits`

- **Does:** Keeps only digits: "+1 (555) 010-0199" → "15550100199"; no digits gives blank.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "step": "keep_digits"
}
```

| Before | After | Why |
|---|---|---|
| `"+1 (555) 010-0199"` | `"15550100199"` | store phone numbers without spaces, brackets or dashes |
| `12345` | `"12345"` | a number becomes text, so leading zeros can be added after |
| `"none"` | blank | a cell with no digits counts as empty |

### `split_take`

- **Does:** Splits on a delimiter and keeps one part: "Smith, John" with "," and part 2 → "John". A negative part counts from the end; a missing part gives blank.
- **Settings:** `delimiter`, `part`, `trim`
- **Fails when:** Never.

```json
{
    "step": "split_take",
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

### `truncate`

- **Does:** Cuts to at most `length` characters.
- **Settings:** `length`
- **Fails when:** Never.

```json
{
    "step": "truncate",
    "length": 4
}
```

| Before | After | Why |
|---|---|---|
| `"Crème brûlée"` | `"Crèm"` | the target field holds 4 characters; accented letters count as one |
| `"Ada"` | `"Ada"` | shorter text is left as it is |

### `pad`

- **Does:** Pads to a length, e.g. 42 → "00042".
- **Settings:** `length`, `with` (default "0"), `side`
- **Fails when:** Never.

```json
{
    "step": "pad",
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

### `map`

- **Does:** Translates values through a list of pairs, ignoring case and surrounding spaces. A value with no pair is
  kept as it was.
- **Settings:** `pairs`
- **Fails when:** Never. Follow it with `one_of` to stop the row on a value the map didn't know.

```json
{
    "step": "map",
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

| Before | After | Why |
|---|---|---|
| `" active "` | `"A"` | vendor status words become your codes, however they are typed |
| `"ZZ"` | `"ZZ"` | an unknown value is kept; add `one_of` to fail it instead |
| blank | blank | an empty cell is not an error |

### `one_of`

- **Does:** Passes the value through unchanged.
- **Settings:** `values`, `ignore_case` (default false)
- **Fails when:** The value isn't one of `values`.

```json
{
    "step": "one_of",
    "values": ["A", "I"]
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| A, I | `"A"` | `"A"` | the map produced a known code |
| A, I | `"ZZ"` | **fails:** `"ZZ" isn't in the list` | a status the map didn't know stops the row, so nothing wrong is imported |
| A, I, ignoring case | `" a "` | `" a "` | compared ignoring case and surrounding spaces; the value isn't changed |
| any | blank | blank (put `require` first to reject blanks) | an empty optional column passes |

### `parse_number`

- **Does:** Reads text as a number: "1,234.50", "$12", "(45)", "12%" → 1234.5, 12, -45, 0.12.
- **Settings:** `decimal` ("." or ","), `strip_currency`
- **Fails when:** The text isn't a number, including a currency sign when `strip_currency` is off.

```json
{
    "step": "parse_number",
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

### `format_number`

- **Does:** Writes a number as text with fixed decimals, e.g. 1234.5 → "1,234.50".
- **Settings:** `decimals`, `decimal`, `thousands`
- **Fails when:** The value isn't a number or numeric text.

```json
{
    "step": "format_number",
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

### `format_currency`

- **Does:** Writes a number as money, the way a locale writes it, e.g. 1234.5 → "$1,234.50".
- **Settings:** `currency` (a three-letter code such as `USD`), `locale` (default `en`), `precision` (default: the
  currency's own decimals)
- **Fails when:** The value isn't a number or numeric text.

```json
{
    "step": "format_currency",
    "currency": "EUR",
    "locale": "de_DE"
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| USD, en_US | `1234.5` | `"$1,234.50"` | an invoice export for a US customer |
| EUR, de_DE | `1234.5` | `"1.234,50 €"` | the locale puts the symbol after and swaps the separators |
| JPY, ja_JP | `1234` | `"￥1,234"` | yen has no decimals, so none are shown |
| USD, en_US, precision 0 | `1234.5` | `"$1,234"` | whole amounts only |
| any | `"lots"` | **fails:** `"lots" isn't a number` | text where a number should be stops the export row |

It uses Laravel's `Number::currency()`, which needs PHP's `intl` extension. The space before `€` is a non-breaking
space, as the locale writes it.

### `parse_boolean`

- **Does:** Reads yes/no, y/n, true/false, 1/0 and x as true or false.
- **Settings:** `blank_is_false`
- **Fails when:** The value isn't one of those words.

```json
{
    "step": "parse_boolean",
    "blank_is_false": false
}
```

| Before | After | Why |
|---|---|---|
| `"Yes"`, `"y"`, `"TRUE"`, `"1"`, `"x"`, `1` | `true` | every common way of writing yes |
| `"No"`, `"n"`, `"false"`, `"0"`, `0` | `false` | every common way of writing no |
| blank | blank (or `false` with `blank_is_false`) | an unticked checkbox column exports as an empty cell |
| `"maybe"` | **fails:** `"maybe" isn't yes or no` | anything ambiguous stops the row |

### `format_boolean`

- **Does:** Writes true or false as the text the other system expects, e.g. "Y" / "N".
- **Settings:** `true`, `false`
- **Fails when:** The value isn't true, false, 1 or 0.

```json
{
    "step": "format_boolean",
    "true": "Y",
    "false": "N"
}
```

| Before | After | Why |
|---|---|---|
| `true` or `1` | `"Y"` | the other system wants Y for yes |
| `false` or `"0"` | `"N"` | …and N for no |
| `"maybe"` | **fails:** `"maybe" isn't yes or no` | anything that is not yes or no stops the export row |

### `if_bool`

- **Does:** Replaces the value with text when a yes or no is true or false. The yes or no is the value itself, or
  another column's when `source_key` is set. It reads yes and no the way `parse_boolean` does.
- **Settings:** `true`, `false`, `source_key` (all optional; leave `true` or `false` out to keep the value on that side)
- **Fails when:** Never. Anything that isn't a yes or no leaves the value as it was.

```json
{
    "step": "if_bool",
    "true": "Current",
    "false": "Former",
    "source_key": "Active"
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| true `"Y"`, false `"N"` | `true` or `" yes "` | `"Y"` | a yes or no written the way the other system wants, like `format_boolean` |
| true `"Y"`, false `"N"` | `"maybe"` | `"maybe"` | unlike `format_boolean`, anything else passes through instead of failing |
| true `"Current"`, false `"Former"`, source_key `Active` | `"Ada"` (the row's `Active` is `"N"`) | `"Former"` | the value is picked from another column's yes or no |
| true `"Yes"` only | `false` | `false` | only the true side is replaced |

`checkSources()` reports the `source_key` column as missing when it isn't in the file.

### `parse_date`

- **Does:** Reads text as a date, in one of six formats.
- **Settings:** `date_format`
- **Fails when:** The text isn't a real date in that format (13/45, extra text, a two-digit year under a four-digit format), or it's an Excel time of day.

```json
{
    "step": "parse_date",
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

### `format_date`

- **Does:** Writes a date as text, in one of six formats.
- **Settings:** `date_format`
- **Fails when:** The value isn't a date, or `Y-m-d` / `Y-m-d H:i:s` text.

```json
{
    "step": "format_date",
    "date_format": "m/d/Y"
}
```

| Before | After | Why |
|---|---|---|
| 2024-03-05 (a date) | `"03/05/2024"` | write dates the way the other system reads them |
| `"2024-03-05 10:15:00"` (database text) | `"03/05/2024"` | dates straight from the database |
| `"soon"` | **fails:** `"soon" isn't a date` | text that is not a date stops the export row |

### `parse_datetime`

- **Does:** Reads text as a date and time.
- **Settings:** `datetime_format`
- **Fails when:** The text isn't a real date and time in that format, or it's an Excel time of day.

```json
{
    "step": "parse_datetime",
    "datetime_format": "m/d/Y g:i A"
}
```

| Format | Before | After | Why |
|---|---|---|---|
| `m/d/Y g:i A` | `"03/05/2024 2:30 PM"` | 2024-03-05 14:30 | a US timestamp with AM/PM |
| `Y-m-d\TH:i:s` | `"2024-03-05T14:30:00"` | 2024-03-05 14:30 | an ISO timestamp from an API export |
| `m/d/Y H:i` | `"13/45/2024 14:30"` | **fails:** `"13/45/2024 14:30" isn't a MM/DD/YYYY HH:MM date and time` | an impossible date is caught |

Formats: `Y-m-d\TH:i:s`, `Y-m-d H:i:s`, `m/d/Y H:i`, `m/d/Y g:i A`, `d/m/Y H:i`.

### `parse_time`

- **Does:** Reads text as a time of day, which joins as `H:i:s`.
- **Settings:** `time_format`
- **Fails when:** The text isn't a real time in that format (25:99).

```json
{
    "step": "parse_time",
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

### `require`

- **Does:** Passes the value through unchanged.
- **Settings:** none
- **Fails when:** The value is blank.

```json
{
    "step": "require"
}
```

| Before | After | Why |
|---|---|---|
| `"0"` | `"0"` | zero is a value, not blank |
| blank | **fails:** `A value is required` | a missing value stops the row with a clear message |

### `matches`

- **Does:** Passes the value through unchanged.
- **Settings:** `kind` (digits, letters, alphanumeric, email), `min`, `max`
- **Fails when:** The value is the wrong kind, or shorter than `min` or longer than `max`.

```json
{
    "step": "matches",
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

A step is a class that implements `Dashworthy\Loom\Contracts\Step`. It describes itself, so Loom can validate, store
and load it like a built-in one. This one shouts the value, with a configurable number of exclamation marks, and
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

    // The name a stored pattern uses: {"step": "shout", "times": 2}
    public static function type(): string
    {
        return 'shout';
    }

    // Laravel rules for its settings, keyed relative to it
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

Publish the config (`php artisan vendor:publish --tag=loom-config`) and add it to `steps` in `config/loom.php`:

```php
'steps' => [
    IfBlankSourceStep::class,
    // … the other built-in steps …
    OneOfStep::class,
    App\Loom\ShoutStep::class,
],
```

That's all. `PatternRules` now checks `{"step": "shout", "times": 9}` in a flow against `max:5` and reports
`fields.0.flow.1.times`, `Pattern::fromArray()` and `toArray()` load and save it, and a failure reports your own
message through `FieldError::message()`. Load a translation file for the `shout::` namespace in your app, or use any
key your app already translates. `tests/CustomStepTest.php` runs this exact step (`tests/Fixtures/ShoutStep.php`)
through the whole cycle.

Two things to know:

- **Types are unique.** Two classes in `steps` claiming the same `type()` fail as soon as patterns are loaded or
  validated.
- **The source check only knows the built-in fallbacks.** `checkSources()` treats `if_blank_source` and
  `if_blank_text` as fallbacks for a missing column. A custom step that supplies a fallback isn't counted.

## Testing

```bash
composer test
```
