# Changelog

All notable changes to `loom` will be documented in this file.

## Unreleased

### Added

- `keep`: keeps only digits, letters or letters and digits (`kind`).
- `parse_date` takes a `date_formats` list, tried in the order listed.
- `between`: fails a number below `min` or above `max` (`too_small`, `too_large`). Reads numbers and numeric text.
- `multiply`: multiplies a number by `factor`, optionally rounding to `decimals`. Reads numbers and numeric text, and
  gives a number.
- `round`: rounds a number to a multiple of `increment`, to the nearest, up or down. Reads numbers and numeric text,
  and gives a number.
- `format_time` and `format_datetime`: the export counterparts of `parse_time` and `parse_datetime` (`not_a_time`,
  `not_a_datetime`).
- `date_between`: fails a date before `not_before` or after `not_after`, each a Y-m-d date or `today±N` (`too_early`,
  `too_late`).
- `add_days`: moves a date by a fixed number of days or by another column's whole number, from -36500 to 36500
  (`offset_not_whole`, `offset_out_of_range`, naming the column). Text comes back as text in the format it was read
  in, with a two-digit year written with four.
- `timezone`: converts a date and time to the `to` timezone, from the offset text gives, or `from`, or the value's own
  zone. Text in a date-only format passes through.
- The date steps (`add_days`, `timezone`, `date_between`, `format_date`, `format_datetime`, `format_time`) share one
  reader: a date, or text in an unambiguous format (`Y-m-d`, `Y-m-d H:i`, `Y-m-d H:i:s`, `Y-m-d\TH:i:s`, with optional
  fractional seconds and an offset written as `Z`, `±HH`, `±HHMM` or `±HH:MM`; `H:i` and `H:i:s` for `format_time`).
  All but `format_time` take an optional `date_formats` list, tried in order after those, for text such as
  `03/05/2024`. Nothing is guessed. Text with no offset keeps its clock time across daylight saving.
- `blank_if`: turns placeholder values such as N/A or 0000-00-00 into blank.
- `not_in`: fails a value that is one of a list (`not_allowed`), the counterpart of `one_of`.
- `require_if`: fails a blank value when another column is filled in, or is one of a list (`required_if`).
- `sentence_case`: lowercases text and capitalises the start of each sentence, past an opening quote or bracket.
- `strip_control`: removes control and invisible characters, turning tabs and line breaks into a space.
- `PatternRules` points a step's `required_with*`, `required_without*` and `prohibits` rules at the same step's
  settings.
- `checkSources()` reports the columns `add_days`, `require_if` and `if_bool` read whatever fallbacks the field has,
  and never counts them as a value.
- `Rules\NotBefore` and `Rules\FiniteNumber`: `between` and `date_between` refuse bounds in the wrong order, and the
  number settings refuse text such as `"1e999"`.

### Changed

- Whatever `PatternRules` accepts, `Pattern::fromArray()` builds: a setting that is missing, null, `""` or only spaces
  is not set; a whole number is read the way the `integer` rule reads it (`30.0`, `"+5"`; not `"007"`), and true or
  false the way the `boolean` rule does (`1`, `"0"`).
- `PatternRules` requires `fields`, `pieces` and each `flow` to be JSON lists, and points sibling rules at the same
  step when a custom step writes them as a pipe-delimited string, a `Rule` object or a studly name.
- `parse_time` puts a time on 1970-01-01 in UTC.
- `keep` digits keeps only ASCII digits; `keep` letters keeps combining marks; `keep` and `strip_control` read text
  that isn't valid UTF-8.
- Number steps fail INF, NAN and text that overflows to them, and never give negative zero.
- The internal text helper is gone; `Value::asText()` holds the join rules.
