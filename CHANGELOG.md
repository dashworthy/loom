# Changelog

All notable changes to `loom` will be documented in this file.

## Unreleased

### Breaking

- `keep_digits` is renamed `keep` (`KeepStep`) and takes a `kind`: `digits`, `letters` or `alphanumeric`. Stored
  `{"step": "keep_digits"}` becomes `{"step": "keep", "kind": "digits"}`.
- `parse_date` takes a list of formats: the `date_format` setting is replaced by `date_formats`, tried in the order
  listed. Stored `"date_format": "m/d/Y"` becomes `"date_formats": ["m/d/Y"]`. There is no fallback for the old key.
- Text becomes a type only in a `parse_*` step. `format_number` and `format_currency` take a number only, and fail on
  numeric text such as `"12.50"`; `format_date` takes a date only, and fails on `Y-m-d` or `Y-m-d H:i:s` text. Put
  `parse_number`, `parse_date` or `parse_datetime` first for text, such as a database's.
- Loom no longer knows a spreadsheet's time-of-day convention (a date on 1899-12-30 or 1904-01-01). `parse_time`
  gives the time on today's date instead of on 1899-12-30, so put `format_time` after it to write the time as text;
  a date and time passes through `parse_time` unchanged. Every date joins as `Y-m-d`, so a date on 1899-12-30 no
  longer joins as `H:i:s`, and `parse_date` and `parse_datetime` pass it through like any other date.

### Added

- `between`: fails a number below `min` or above `max` (`too_small`, `too_large`). Takes a number only.
- `multiply`: multiplies a number by `factor`, optionally rounding to `decimals`. Takes a number only.
- `round`: rounds a number to a multiple of `increment`, to the nearest, up or down. Takes a number only.
- `format_time` and `format_datetime`: the export counterparts of `parse_time` and `parse_datetime` (`not_a_time`,
  `not_a_datetime`). Take a date only.
- `date_between`: fails a date before `not_before` or after `not_after`, each a Y-m-d date or `today±N` (`too_early`,
  `too_late`). Takes a date only.
- `add_days`: moves a date by a fixed number of days or by another column's whole number. Takes a date only.
- `blank_if`: turns placeholder values such as N/A or 0000-00-00 into blank.
- `not_in`: fails a value that is one of a list (`not_allowed`), the counterpart of `one_of`.
- `require_if`: fails a blank value when another column is filled in, or is one of a list (`required_if`).
- `sentence_case`: lowercases text and capitalises the start of each sentence.
- `strip_control`: removes control and invisible characters, turning tabs and line breaks into a space.
- `PatternRules` points a step's `required_with*`, `required_without*` and `prohibits` rules at the same step's
  settings.
- `checkSources()` reports the columns `add_days` and `require_if` read.

### Changed

- A whole-number setting is read the way Laravel's `integer` rule reads it (`filter_var`), so `"+5"` is accepted and
  `"007"` is refused.
- `CellText` is gone; `Value::asText()` holds the join rules.
