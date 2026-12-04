# Changelog

All notable changes to `loom` will be documented in this file.

## Unreleased

### Breaking

- `keep_digits` is renamed `keep` (`KeepStep`) and takes a `kind`: `digits`, `letters` or `alphanumeric`. Stored
  `{"step": "keep_digits"}` becomes `{"step": "keep", "kind": "digits"}`.
- `parse_date` takes a list of formats: the `date_format` setting is replaced by `date_formats`, tried in the order
  listed. Stored `"date_format": "m/d/Y"` becomes `"date_formats": ["m/d/Y"]`. There is no fallback for the old key.
- `Value::$cell` is now `Value::$value` (`new Value(value: …)`, `$value->value`), and `Row::$cells` is now
  `Row::$values` (`new Row(values: […])`). Loom doesn't depend on where its values come from, so it no longer speaks of
  cells.
- A date with a time joins, and reaches text steps, as ISO 8601 with its own offset (`2024-03-05T14:30:00+00:00`)
  instead of only its date, so the time is no longer lost. A date at midnight still joins as `Y-m-d`. Error messages
  quote a date with a time the same way.
- Loom no longer knows a spreadsheet's time-of-day convention (a date on 1899-12-30 or 1904-01-01). `parse_time`
  gives the time on today's date instead of on 1899-12-30, so put `format_time` after it to write the time as text;
  a date and time passes through `parse_time` unchanged. Every date joins as `Y-m-d`, so a date on 1899-12-30 no
  longer joins as `H:i:s`, and `parse_date` and `parse_datetime` pass it through like any other date.

### Added

- `between`: fails a number below `min` or above `max` (`too_small`, `too_large`). Reads numbers and numeric text.
- `multiply`: multiplies a number by `factor`, optionally rounding to `decimals`. Reads numbers and numeric text, and
  gives a number.
- `round`: rounds a number to a multiple of `increment`, to the nearest, up or down. Reads numbers and numeric text,
  and gives a number.
- `format_time` and `format_datetime`: the export counterparts of `parse_time` and `parse_datetime` (`not_a_time`,
  `not_a_datetime`).
- `date_between`: fails a date before `not_before` or after `not_after`, each a Y-m-d date or `today±N` (`too_early`,
  `too_late`).
- `add_days`: moves a date by a fixed number of days or by another column's whole number. Text comes back as text in
  the format it was read in.
- The date steps (`add_days`, `date_between`, `format_date`, `format_datetime`, `format_time`) share one reader: a
  date, or text in an unambiguous format (`Y-m-d`, `Y-m-d H:i`, `Y-m-d H:i:s`, `Y-m-d\TH:i:s`, ISO 8601 with an
  offset; `H:i` and `H:i:s` for `format_time`). All but `format_time` take an optional `date_formats` list, tried in
  order after those, for text such as `03/05/2024`. Nothing is guessed.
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
- The internal text helper is gone; `Value::asText()` holds the join rules.
