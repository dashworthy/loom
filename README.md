![Loom — Mappings as data: any row in, clean, typed values out.](art/banner.svg)

# Loom

A Laravel package that turns one source row into target values through a **pattern**: a mapping stored as data, not code.
The same engine maps rows in (a vendor's row → our fields), out (our row → someone else's layout), and between any two
shapes, such as API payloads or rows from another database.

It knows nothing about where rows come from or go to. It takes plain PHP values in and gives plain PHP values and
errors back.

## Contents

- [Installation](#installation)
- [Patterns](#patterns)
- [Mapping a row](#mapping-a-row)
    - [Errors](#errors)
- [Checking sources before work starts](#checking-sources-before-work-starts)
- [Stored patterns: validating and loading](#stored-patterns-validating-and-loading)
- [Steps](#steps)
    - [Dates as text](#dates-as-text)
    - [`if_blank_source`](#if_blank_source)
    - [`if_blank_text`](#if_blank_text)
    - [`blank_if`](#blank_if)
    - [`trim`](#trim)
    - [`collapse_spaces`](#collapse_spaces)
    - [`strip_control`](#strip_control)
    - [`upper`](#upper)
    - [`lower`](#lower)
    - [`title_case`](#title_case)
    - [`sentence_case`](#sentence_case)
    - [`replace`](#replace)
    - [`keep`](#keep)
    - [`split_take`](#split_take)
    - [`truncate`](#truncate)
    - [`pad`](#pad)
    - [`map`](#map)
    - [`one_of`](#one_of)
    - [`not_in`](#not_in)
    - [`parse_number`](#parse_number)
    - [`format_number`](#format_number)
    - [`multiply`](#multiply)
    - [`round`](#round)
    - [`format_currency`](#format_currency)
    - [`parse_boolean`](#parse_boolean)
    - [`if_bool`](#if_bool)
    - [`parse_date`](#parse_date)
    - [`format_date`](#format_date)
    - [`add_days`](#add_days)
    - [`timezone`](#timezone)
    - [`parse_datetime`](#parse_datetime)
    - [`format_datetime`](#format_datetime)
    - [`parse_time`](#parse_time)
    - [`format_time`](#format_time)
    - [`require`](#require)
    - [`require_if`](#require_if)
    - [`matches`](#matches)
    - [`between`](#between)
    - [`date_between`](#date_between)
- [Writing your own step](#writing-your-own-step)
- [Testing](#testing)

## Installation

Loom needs PHP 8.4 with the `intl` extension, and Laravel 13.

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
   bools become `1` or `0`, and dates become ISO 8601 with their own offset (`2024-03-05T14:30:00+00:00`), which the
   date steps read back. A date from `parse_date` joins as `2024-03-05T00:00:00+00:00`, and a time from `parse_time`
   joins on 1970-01-01 in UTC (`1970-01-01T14:30:00+00:00`). Use `format_date`, `format_time` or `format_datetime` for any other form.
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

A blank value passes through every step except `require`, `require_if`, `if_blank_source`, `if_blank_text` and
`parse_boolean` with `blank_is_false`, so only `require` and `require_if` can fail on blank.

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
use Dashworthy\Loom\Steps\KeepStep;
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
        flow: [new TrimStep, new ParseDateStep(formats: [DateFormat::MonthDayYear])],
    ),
    new ColumnPattern(
        targetKey: 'status',
        pieces: [new SourcePiece(sourceKey: 'Status')],
        flow: [new MapStep(pairs: ['Active' => 'A', 'Inactive' => 'I']), new OneOfStep(values: ['A', 'I'])],
    ),
    new ColumnPattern(
        targetKey: 'zip',
        pieces: [new SourcePiece(sourceKey: 'Zip')],
        flow: [new KeepStep(kind: TextKind::Digits), new PadStep(length: 5), new MatchesStep(kind: TextKind::Digits, min: 5, max: 5)],
    ),
]);

$loom   = new Loom(pattern: $pattern);
$mapped = $loom->map(row: new Row(values: [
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
| `parse_date` | `loom::errors.not_a_date_in_format` | `"13/45/2024" isn't a MM/DD/YYYY or YYYY-MM-DD date` |
| `parse_datetime` | `loom::errors.not_a_datetime_in_format` | `"13/45/2024 14:30" isn't a MM/DD/YYYY HH:MM date and time` |
| `parse_time` | `loom::errors.not_a_time_in_format` | `"25:99" isn't a HH:MM time` |
| `format_date`, `date_between`, `add_days`, `timezone` | `loom::errors.not_a_date` | `"soon" isn't a date` |
| `format_datetime` | `loom::errors.not_a_datetime` | `"soon" isn't a date and time` |
| `format_time` | `loom::errors.not_a_time` | `"25:99" isn't a time` |
| `parse_number`, `format_number`, `format_currency`, `multiply`, `round`, `between` | `loom::errors.not_a_number` | `"twelve" isn't a number` |
| `add_days` | `loom::errors.offset_not_whole`, `offset_out_of_range` | `"Net 30" in "Terms" isn't a whole number of days` |
| `parse_boolean` | `loom::errors.not_a_boolean` | `"maybe" isn't yes or no` |
| `one_of` | `loom::errors.not_in_list` | `"ZZ" isn't in the list` |
| `not_in` | `loom::errors.not_allowed` | `"test" isn't allowed` |
| `require` | `loom::errors.required` | `A value is required` |
| `require_if` | `loom::errors.required_if` | `A value is required when "Type" is "Commercial"` |
| `matches` | `loom::errors.not_digits`, `not_letters`, `not_alphanumeric`, `not_email`, `too_short`, `too_long` | `"12a" must be digits only` |
| `between` | `loom::errors.too_small`, `too_large` | `"0" must be at least 1` |
| `date_between` | `loom::errors.too_early`, `too_late` | `"2024-03-04" must be on or after 2024-03-05` |

`message(locale: 'fr')` translates when called, using the current locale when none is given. Publish the
translations to change the wording or add a language:

```bash
php artisan vendor:publish --tag=loom-translations
```

`Row::isBlank()` is true when every value is null. Skip those rows, so a pattern's fixed text never turns an empty row
into a record.

## Checking sources before work starts

```php
$problems = $loom->checkSources(availableSourceKeys: ['First', 'Start'], requiredKeys: ['name', 'country']);
```

`checkSources()` gives one `SourceProblem` for each of these:

- **`Missing`**: a source the pattern uses isn't available and has no fallback. This applies to optional fields too.
  An `if_blank_text` step, or an `if_blank_source` step whose source is available, counts as a fallback.
  A column a step reads only to decide what to do (`require_if`'s condition, `if_bool`'s yes or no, `add_days`'
  offset) is reported whatever fallbacks the field has, since no fallback stands in for it.
- **`Unmapped`**: a required key has no field in the pattern.
- **`NoValue`**: a required key can't produce a value. A separator or label next to a missing column is not a value. Nor is
  a column a step reads only to decide what to do.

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

- **Structure:** `fields`, each `pieces` and each `flow` are JSON lists, not objects; every column has a unique
  `target_key` and at least one piece; every piece type and every flow entry's `step` is known.
- **Limits:** the counts in `config/loom.php`.
- **Text:** empty or overlong text, source keys and labels. A lone space is a valid separator.
- **Settings:** each one's own `rules()`, such as a valid `date_formats` list, or a map with no repeated from-value.

Whatever the rules accept, `Pattern::fromArray()` builds. A setting left out, `null`, `""` or only spaces is not set, as Laravel's
rules treat it. A whole number may be written as `30`, `30.0` or `"30"`, as the `integer` rule reads it, and true or
false as `true`, `false`, `1`, `0`, `"1"` or `"0"`, as the `boolean` rule does.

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
  unchanged), and blank stays blank. Only `require`, `require_if`, `if_blank_source`, `if_blank_text`, and
  `parse_boolean` with `blank_is_false`, act on blank.
- **Typed values, or text read unambiguously:** steps read typed values (numbers, bools, dates), or text they can read
  without guessing: finite numeric text such as `"12.5"` for the number steps (never INF or NAN, nor text such as
  `"1e999"` that overflows to them), and [dates as text](#dates-as-text) for the date steps. The `parse_*` steps are
  for turning text into a typed value with an explicit format, such as `"1,234.50"` or `"2:30 PM"`. Reading files,
  and every quirk of a file format, belongs to the reader in front of Loom.

### Dates as text

The date steps (`format_date`, `add_days`, `format_datetime`, `format_time` and `date_between`) read a date, or text in
one of these formats, each with a four-digit year first:

- `Y-m-d`, `Y-m-d H:i`, `Y-m-d H:i:s` and `Y-m-d\TH:i:s`, each with optional fractional seconds after the seconds
  (`2024-03-05 14:30:00.123456`, as a database writes it);
- the same with an offset after the seconds: `Z`, `±HH`, `±HHMM` or `±HH:MM` (`2024-03-05T14:30:00.000000Z`, as
  Laravel and JavaScript write ISO 8601, or `2024-03-05 14:30:00+00`, as Postgres does). Only an offset counts, not a
  zone name or abbreviation.

Then they try each of their own `date_formats`, in order. Nothing else is guessed, so `03/05/2024` is read only when
`date_formats` names `m/d/Y` or `d/m/Y`.

Text with no offset is read as the clock time it writes, in UTC, which has no daylight saving. So a step that writes
text keeps that clock time exactly, even one the app's timezone skips or repeats (`2024-03-10 02:30` in New York).
A step that gives text back writes it in the format it was read, except that an offset is written as `±HH:MM`,
fractional seconds with six digits, and a two-digit year with four, so a moved date is never read back in the wrong
century.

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

### `blank_if`

- **Does:** Turns placeholder values into blank, so the steps after it see a real blank and `if_blank_text` or
  `if_blank_source` can fill it in. Compares ignoring case and surrounding spaces; a number or date is compared as its
  text, so `0` can be listed.
- **Settings:** `values` (at least one, no two the same once case and spaces are ignored)
- **Fails when:** Never.

```json
{
    "step": "blank_if",
    "values": ["N/A", "-", "TBD", "none", "0000-00-00"]
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| N/A, -, TBD | `" n/a "` | blank | a placeholder is not a value, so `parse_date` after it doesn't fail on it |
| 0000-00-00 | `"0000-00-00"` | blank | the zero date some databases export for "no date" |
| 0 | `0` | blank | a number is compared as its text |
| N/A, -, TBD | `"Ada"` | `"Ada"` | anything else passes through unchanged |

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
| `"   "` | blank | a value holding only spaces counts as empty |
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
| `"North⇥⇥Street"` (two tabs) | `"North Street"` | tabs pasted in from another document |

### `strip_control`

- **Does:** Removes control and invisible characters from anywhere in the text: control characters, zero-width
  characters (U+200B to U+200D, U+2060), the byte order mark (U+FEFF), soft hyphens (U+00AD) and other format
  characters. A run of tabs and line breaks becomes one space, so words don't run together, and then the edges are
  trimmed; blank if nothing is left. Each byte that isn't valid UTF-8 becomes U+FFFD (�), so the text can be read.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "step": "strip_control"
}
```

| Before | After | Why |
|---|---|---|
| `"Main⇥St\u{200B}reet\r\n"` | `"Main Street"` | a tab becomes a space, and a zero-width space and line break pasted from a web page go |
| `"Unit 4\nMain St"` | `"Unit 4 Main St"` | a line break inside a value becomes a space |
| `"co\u{00AD}operate"` | `"cooperate"` | a soft hyphen is invisible, but would break a match or a lookup |
| `"\u{200B}"` | blank | a value with only invisible characters counts as empty |

Spaces already in the text are kept; put `collapse_spaces` after it to merge them.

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

### `sentence_case`

- **Does:** Lowercases the text, then capitalises the first letter of the text and of each sentence after a `.`, `!`
  or `?` and a space, past any opening quote or bracket. A sentence that starts with a digit (`2nd`, `10am`) stays
  lowercase.
- **Settings:** none
- **Fails when:** Never.

```json
{
    "step": "sentence_case"
}
```

| Before | After | Why |
|---|---|---|
| `"PLEASE PLACE BEHIND GATE. CALL FIRST!"` | `"Please place behind gate. Call first!"` | notes and instructions typed in capitals |
| `"is it open? ring twice"` | `"Is it open? Ring twice"` | each sentence starts with a capital |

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

### `keep`

- **Does:** Keeps only the characters of one kind, the way `matches` defines them, and removes everything else. The
  result is text, so leading zeros stay; blank if nothing is left. Digits are the ASCII digits 0 to 9. Letters keep
  their combining marks, so a decomposed accent or an Indic vowel sign stays with its letter. Bytes that aren't valid
  UTF-8 are dropped.
- **Settings:** `kind` (`digits`, `letters` or `alphanumeric`)
- **Fails when:** Never.

```json
{
    "step": "keep",
    "kind": "digits"
}
```

| Kind | Before | After | Why |
|---|---|---|---|
| digits | `"(555) 123-4567"` | `"5551234567"` | store phone numbers without spaces, brackets or dashes |
| digits | `12345` | `"12345"` | a number becomes text, so leading zeros can be added after |
| alphanumeric | `"AB-123/4"` | `"AB1234"` | account codes without separators |
| letters | `"Unit 4B"` | `"UnitB"` | letters only, accented ones included |
| digits | `"none"` | blank | a value with no digits counts as empty |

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
| length 5 | `42` | `"00042"` | an ID stored as a number lost its leading zeros |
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
| blank | blank | an empty value is not an error |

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

### `not_in`

- **Does:** Passes the value through unchanged.
- **Settings:** `values` (at least one, no two the same once case and spaces are ignored)
- **Fails when:** The value is one of `values`, ignoring case and surrounding spaces.

```json
{
    "step": "not_in",
    "values": ["test", "unknown"]
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| test, unknown | `" TEST "` | **fails:** `" TEST " isn't allowed` | test rows in a vendor file stop instead of being imported |
| test, unknown | `"Ada"` | `"Ada"` | anything else passes |
| any | blank | blank | an empty optional column passes |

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

### `multiply`

- **Does:** Multiplies a number by `factor`, for unit changes: cents to dollars, pounds to kilograms, a percent to a
  fraction. The result is a whole number when the value (or its text) and the factor are both whole numbers written
  without a decimal point, `decimals` isn't set and the product fits in an int; otherwise a decimal, rounded to
  `decimals` when that is set, so `12.0` × 3 gives `36.0`.
- **Settings:** `factor`, `decimals` (0 to 10, optional)
- **Fails when:** The value isn't a number or numeric text.

```json
{
    "step": "multiply",
    "factor": 0.01,
    "decimals": 2
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| factor 0.01, 2 decimals | `1999` | `19.99` | prices stored in cents become dollars |
| factor 0.45359237, 3 decimals | `10` | `4.536` | pounds become kilograms |
| factor 0.01 | `"12.5"` | `0.125` | a percent becomes a fraction |
| factor 3 | `12` | `36` | whole times whole stays whole |
| any | `"lots"` | **fails:** `"lots" isn't a number` | text where a number should be stops the row |

### `round`

- **Does:** Rounds a number to a multiple of `increment`: to the nearest (halves away from zero), up (towards positive
  infinity) or down (towards negative infinity). The result has the increment's decimals, so no float noise; it is a
  whole number when the increment and the result are whole.
- **Settings:** `increment` (at least 0.0000000001, default 1), `mode` (`nearest`, `up` or `down`, default `nearest`)
- **Fails when:** The value isn't a number or numeric text.

```json
{
    "step": "round",
    "increment": 0.25,
    "mode": "up"
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| 0.25, up | `2.1` | `2.25` | bill time in quarter hours, rounding up |
| 5, down | `7` | `5` | bands of five |
| 1, nearest | `2.5` | `3` | halves go away from zero |
| 0.1, nearest | `"12.34"` | `12.3` | numeric text is read as a number |
| any | `"lots"` | **fails:** `"lots" isn't a number` | text where a number should be stops the row |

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
| blank | blank (or `false` with `blank_is_false`) | a yes/no value left empty stays empty, or counts as no |
| `"maybe"` | **fails:** `"maybe" isn't yes or no` | anything ambiguous stops the row |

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
| true `"Y"`, false `"N"` | `true` or `" yes "` | `"Y"` | a yes or no written the way the other system wants |
| true `"Y"`, false `"N"` | `"maybe"` | `"maybe"` | anything else passes through; add `one_of` with `["Y", "N"]` after it to fail the row instead |
| true `"Current"`, false `"Former"`, source_key `Active` | `"Ada"` (the row's `Active` is `"N"`) | `"Former"` | the value is picked from another column's yes or no |
| true `"Yes"` only | `false` | `false` | only the true side is replaced |

`checkSources()` reports the `source_key` column as missing when it isn't available, whatever fallbacks the field has.

### `parse_date`

- **Does:** Reads text as a date, trying each of `date_formats` in the order listed; the first that matches wins, so the
  order decides text that fits more than one, such as `03/05/2024` under both `m/d/Y` and `d/m/Y`. A date passes
  through unchanged.
- **Settings:** `date_formats` (one to six formats, no repeats)
- **Fails when:** The text isn't a real date in any of the formats (13/45, extra text, a two-digit year under a
  four-digit format).

```json
{
    "step": "parse_date",
    "date_formats": ["d/m/Y", "Y-m-d"]
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| `d/m/Y` | `"05/03/2024"` | 2024-03-05 (a date) | UK dates put the day first |
| `d/m/Y`, `Y-m-d` | `"2024-03-05"` | 2024-03-05 | a file that mixes formats, tried in order |
| `m/d/Y`, `d/m/Y` | `"03/05/2024"` | 2024-03-05 | fits both, so the first format listed decides |
| `m/d/Y` | `"13/45/2024"` | **fails:** `"13/45/2024" isn't a MM/DD/YYYY date` | an impossible date is caught, not rolled over into 2025 |
| `m/d/Y`, `Y-m-d` | `"soon"` | **fails:** `"soon" isn't a MM/DD/YYYY or YYYY-MM-DD date` | the message lists every format tried |
| `m/d/Y` | `"03/05/24"` | **fails:** `"03/05/24" isn't a MM/DD/YYYY date` | a two-digit year is refused instead of guessed |
| `m/d/Y` | `45356` | **fails:** `"45356" isn't a MM/DD/YYYY date` | a number is not read as a date; turning one into a date is the reader's job |
| any | a date | the same date | a value that is already a date needs no parsing |

Formats: `m/d/y`, `m/d/Y`, `d/m/y`, `d/m/Y`, `Y-m-d`, `n/j/Y`.

### `format_date`

- **Does:** Writes a date as text, in one of six formats.
  Reads [dates as text](#dates-as-text) in an unambiguous format, or in one of `date_formats`.
- **Settings:** `date_format`, `date_formats` (optional, the same formats as `parse_date`'s)
- **Fails when:** The value isn't a date or text it can read.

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
| `"05/03/2024"`, with `date_formats` `["d/m/Y"]` | `"03/05/2024"` | a UK date rewritten for a US system |
| `"05/03/2024"` | **fails:** `"05/03/2024" isn't a date` | an order that isn't listed is never guessed |
| `"soon"` | **fails:** `"soon" isn't a date` | text that is not a date stops the export row |

### `add_days`

- **Does:** Moves a date by a number of days: a fixed `days` (negative goes back), or the whole number in another
  column when `source_key` is set. Keeps any time of day. A blank offset column leaves the value as it was.
  Reads [dates as text](#dates-as-text) in an unambiguous format, or in one of `date_formats`.
  A date gives a date back, and text gives text back in the format it was read in.
- **Settings:** `days` (-36500 to 36500) or `source_key`, exactly one of them; `date_formats` (optional, the same
  formats as `parse_date`'s)
- **Fails when:** The value isn't a date or text it can read, or the `source_key` column isn't a whole number from
  -36500 to 36500: a whole number, a decimal with nothing after the point (`30.0`) or whole number text (`"30"`). The
  message names the column, and the field keeps its date as the failed input.

```json
{
    "step": "add_days",
    "source_key": "Terms"
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| days 3 | 2024-02-27 (a date) | 2024-03-01 | a fixed lead time |
| days -1 | `"2024-03-01"` | `"2024-02-29"` | the day before, as text in the same format |
| days 30, `date_formats` `["m/d/Y"]` | `"03/05/2024"` | `"04/04/2024"` | a US date moves and stays a US date |
| source_key `Terms` | `"2024-03-05"` (the row's `Terms` is `30` or `"30"`) | `"2024-04-04"` | a due date from an invoice date and its terms |
| source_key `Terms` | `"2024-03-05"` (the row's `Terms` is blank) | `"2024-03-05"` | no terms, so the date is left as it was |
| source_key `Terms` | `"2024-03-05"` (the row's `Terms` is `"Net 30"`) | **fails:** `"Net 30" in "Terms" isn't a whole number of days` | an offset that isn't a whole number stops the row |
| source_key `Terms` | `"2024-03-05"` (the row's `Terms` is `45356`) | **fails:** `"45356" in "Terms" must be from -36500 to 36500 days` | a date in the terms column is caught, not added |
| days 1 | `"05/03/2024"` | **fails:** `"05/03/2024" isn't a date` | an order that isn't listed is never guessed |

`checkSources()` reports the `source_key` column as missing when it isn't available, whatever fallbacks the field has.

### `timezone`

- **Does:** Converts a date and time to the `to` timezone. The time is taken to be in the offset ISO 8601 text gives;
  otherwise in `from`, when that is set, whatever zone the value had; otherwise in the zone the value already has (the
  app's timezone for text). Text in a date-only format (`Y-m-d`, or one of `date_formats`) passes through unchanged,
  since converting midnight would move the date. A date value is always converted, even at midnight.
  Text is read when it is in an unambiguous format (`Y-m-d`, `Y-m-d H:i`, `Y-m-d H:i:s`, `Y-m-d\TH:i:s`, or ISO 8601
  with an offset), or in one of `date_formats`, tried in order. A date gives a date back, and text gives text back in
  the format it was read in, with ISO 8601 text showing the new offset.
  A clock time that a daylight saving change skips in `from` (02:30 on the spring-forward day) is read as the hour
  after, and one that happens twice (01:30 on the fall-back day) as the first, as PHP reads them.
- **Settings:** `to` (a timezone name such as `America/Chicago`), `from` (optional, a timezone name), `date_formats`
  (optional, the same formats as `parse_date`'s)
- **Fails when:** The value isn't a date or text it can read.

```json
{
    "step": "timezone",
    "from": "America/Chicago",
    "to": "UTC"
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| from `America/Chicago`, to `UTC` | `"2024-03-05 14:30"` | `"2024-03-05 20:30"` | a vendor's local times stored as UTC on import |
| to `America/Chicago` (app timezone UTC) | 2024-03-05 14:30 UTC (a date and time) | 2024-03-05 08:30 in Chicago | UTC times written in a customer's zone on export |
| from and to `America/Chicago` | 2024-03-05 14:30 UTC (a date and time) | 2024-03-05 14:30 in Chicago | the clock time is right, but needs the zone it was meant in |

### `parse_datetime`

- **Does:** Reads text as a date and time.
- **Settings:** `datetime_format`
- **Fails when:** The text isn't a real date and time in that format. A date passes through unchanged.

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

### `format_datetime`

- **Does:** Writes a date and time as text, in one of five formats. A date with no time is written at midnight.
  Reads [dates as text](#dates-as-text) in an unambiguous format, or in one of `date_formats`.
- **Settings:** `datetime_format`, `date_formats` (optional, the same formats as `parse_date`'s)
- **Fails when:** The value isn't a date or text it can read. Put `parse_datetime` first for text with a time in
  another order, such as `03/05/2024 2:30 PM`.

```json
{
    "step": "format_datetime",
    "datetime_format": "m/d/Y g:i A"
}
```

| Before | After | Why |
|---|---|---|
| 2024-03-05 14:30 (a date and time) | `"03/05/2024 2:30 PM"` | write timestamps the way the other system reads them |
| `"2024-03-05 14:30:00"` (database text) | `"03/05/2024 2:30 PM"` | timestamps straight from the database |
| `"soon"` | **fails:** `"soon" isn't a date and time` | text that is not a date and time stops the export row |

Formats: `Y-m-d\TH:i:s`, `Y-m-d H:i:s`, `m/d/Y H:i`, `m/d/Y g:i A`, `d/m/Y H:i`.

### `parse_time`

- **Does:** Reads text as a time of day, on a fixed date: 1970-01-01 in UTC, which has no daylight saving, so the
  result never depends on the day the row is mapped. Put `format_time` after it to write the time as text; without
  it, the value joins as `1970-01-01T14:30:00+00:00`. A date and time passes through unchanged.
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
| `g:i A` | `"2:30 PM"` | 14:30:00 (on 1970-01-01, UTC) | times written with AM/PM |
| `H:i:s` | `"14:30:05"` | 14:30:05 (on 1970-01-01, UTC) | 24-hour times with seconds |
| any | 2024-03-05 09:45 (a date and time) | the same date and time | `format_time` reads only its time |
| `H:i` | `"25:99"` | **fails:** `"25:99" isn't a HH:MM time` | an impossible time is caught |

Formats: `H:i`, `H:i:s`, `g:i A`, `g:i:s A`.

### `format_time`

- **Does:** Writes the time of a date as text, in one of four formats. Text is read when it is a time on its own
  (`H:i` or `H:i:s`) or a date and time in one of the unambiguous formats of [dates as text](#dates-as-text).
- **Settings:** `time_format`
- **Fails when:** The value isn't a date or text it can read. Put `parse_time` first for other times, such as
  `2:30 PM`.

```json
{
    "step": "format_time",
    "time_format": "g:i A"
}
```

| Before | After | Why |
|---|---|---|
| 14:30:00 (from `parse_time`) | `"2:30 PM"` | write times with AM/PM |
| 2024-03-05 09:45 (a date and time) | `"9:45 AM"` | only the time of a full timestamp |
| `"14:30:05"` (database text) | `"2:30 PM"` | times straight from the database |
| `"25:99"` | **fails:** `"25:99" isn't a time` | text that is not a time stops the export row |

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

### `require_if`

- **Does:** Passes the value through unchanged.
- **Settings:** `source_key`, `values` (optional, compared ignoring case and surrounding spaces)
- **Fails when:** The value is blank and the `source_key` column isn't blank, or, with `values` set, is one of them.

```json
{
    "step": "require_if",
    "source_key": "Type",
    "values": ["Commercial"]
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| Type, Commercial | blank (the row's `Type` is `"Commercial"`) | **fails:** `A value is required when "Type" is "Commercial"` | a commercial customer needs a company name |
| Type, Commercial | blank (the row's `Type` is `"Residential"`) | blank | anyone else may leave it empty |
| Type, no values | blank (the row's `Type` is blank) | blank | the condition holds only when the other column is filled in |
| any | `"Acme"` | `"Acme"` | a value always passes |

`checkSources()` reports the `source_key` column as missing when it isn't available, whatever fallbacks the field has.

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

### `between`

- **Does:** Passes a number through unchanged.
- **Settings:** `min`, `max` (at least one; `max` not below `min`)
- **Fails when:** The value isn't a number or numeric text, or it's below `min` or above `max`.

```json
{
    "step": "between",
    "min": 1,
    "max": 99
}
```

| Settings | Before | After | Why |
|---|---|---|---|
| 1 to 99 | `"12"` | `"12"` | a quantity in range is kept as it was |
| 1 to 99 | `0` | **fails:** `"0" must be at least 1` | an order line can't be for nothing |
| max 2.5 | `3` | **fails:** `"3" must be at most 2.5` | a weight over the limit stops the row |
| any | `"lots"` | **fails:** `"lots" isn't a number` | text where a number should be stops the row |
| any | blank | blank (put `require` first to reject blanks) | an empty optional column passes |

### `date_between`

- **Does:** Passes a date through unchanged, comparing dates only. Each bound is a `Y-m-d` date, or `today` with an
  optional offset in days (`today+30`, `today-7`), taken in the app's timezone when the row is mapped.
  Reads [dates as text](#dates-as-text) in an unambiguous format, or in one of `date_formats`.
- **Settings:** `not_before`, `not_after` (at least one, each a real date or `today±N`; `not_after` not before
  `not_before` when both are dates or both are `today±N`); `date_formats` (optional, the same formats as `parse_date`'s)
- **Fails when:** The value isn't a date or text it can read, or it's before `not_before` or after `not_after`.

```json
{
    "step": "date_between",
    "not_before": "today",
    "not_after": "today+90"
}
```

| Settings (today is 2024-03-05) | Before | After | Why |
|---|---|---|---|
| today to today+90 | `"2024-04-01"` | `"2024-04-01"` | a delivery date in the next 90 days is kept |
| not before today | 2024-03-04 (a date) | **fails:** `"2024-03-04T00:00:00+00:00" must be on or after 2024-03-05` | a delivery can't be booked in the past |
| not after 2024-12-31 | `"2025-01-02 09:00:00"` | **fails:** `"2025-01-02 09:00:00" must be on or before 2024-12-31` | only the date counts, not the time |
| not after today, `date_formats` `["d/m/Y"]` | `"05/03/2024"` | `"05/03/2024"` | a UK date, read in the format listed |
| any | `"03/05/2024"` | **fails:** `"03/05/2024" isn't a date` | an order that isn't listed is never guessed |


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
            throw new StepFailed(messageKey: 'shout::errors.question', parameters: ['input' => $value->asText()], input: $value->value);
        }

        return new Value(mb_strtoupper($value->asText()) . str_repeat('!', $this->times));
    }
}
```

A rule may name another of the step's settings the same way, e.g. `['min' => ['required_without:max']]`:
`required_with`, `required_with_all`, `required_without`, `required_without_all` and `prohibits` are pointed at the
same step when `PatternRules` validates a pattern.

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

CI also requires 100% code coverage. Check it locally with `composer test:coverage`, which needs the pcov or xdebug
extension:

```bash
composer test:coverage
```
