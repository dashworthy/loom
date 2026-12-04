# Changelog

All notable changes to `loom` will be documented in this file.

## Unreleased

### Breaking

- `keep_digits` is renamed `keep` (`KeepStep`) and takes a `kind`: `digits`, `letters` or `alphanumeric`. Stored
  `{"step": "keep_digits"}` becomes `{"step": "keep", "kind": "digits"}`.
- `parse_date` takes a list of formats: the `date_format` setting is replaced by `date_formats`, tried in the order
  listed. Stored `"date_format": "m/d/Y"` becomes `"date_formats": ["m/d/Y"]`. There is no fallback for the old key.

### Added

- `between`: fails a number below `min` or above `max` (`too_small`, `too_large`).
- `multiply`: multiplies a number by `factor`, optionally rounding to `decimals`.
- `round`: rounds a number to a multiple of `increment`, to the nearest, up or down.
- `format_time` and `format_datetime`: the export counterparts of `parse_time` and `parse_datetime` (`not_a_time`,
  `not_a_datetime`).
- `date_between`: fails a date before `not_before` or after `not_after`, each a Y-m-d date or `today±N` (`too_early`,
  `too_late`).
- `add_days`: moves a date by a fixed number of days or by another column's whole number.
- `parse_date` reads Excel serial day numbers when `serial` is on.
- `blank_if`: turns placeholder values such as N/A or 0000-00-00 into blank.
- `not_in`: fails a value that is one of a list (`not_allowed`), the counterpart of `one_of`.
- `require_if`: fails a blank value when another column is filled in, or is one of a list (`required_if`).
- `sentence_case`: lowercases text and capitalises the start of each sentence.
- `strip_control`: removes control and invisible characters, turning tabs and line breaks into a space.
- `PatternRules` points a step's `required_with*`, `required_without*` and `prohibits` rules at the same step's
  settings.
- `checkSources()` reports the columns `add_days` and `require_if` read.
