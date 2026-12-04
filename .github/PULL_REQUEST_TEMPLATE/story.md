<!--
Help the reviewer understand the change visually. Skip the preamble and keep prose brief.
Pick the smallest view that makes each point clear, and place it next to the short text it supports.
Keep only the calls, files, settings, and boundaries the reviewer needs.
You may use one view or several; you will rarely need all of them. Don't overwhelm the reader.
Delete any section that doesn't apply, along with these comments.

Use for a story slice, a new or changed step, a refactor, or tooling (OpenSpec config, CI, docs, dependency bumps).
A fix for behavior already wrong on 0.x uses bug.md.
Open this template with ?template=story.md on the compare URL. From a script or agent, copy it to a file, fill it in,
and pass it to `gh pr create --body-file`: `--template` only works in an interactive editor.
-->

**Story:** STRY0000000 · **Slice:** N of M · **Depends on:** <change name, or "none"> (#PR)

## Summary

<!-- A few sentences: what changes, and why. -->

## Breaking changes

<!--
Every change to stored pattern JSON (a step's type or settings, or its result for existing input) or to the public PHP
API, with what a stored pattern or caller has to change. Each one is also under Breaking in CHANGELOG.md.

| Was | Now | What to change |
| --- | --- | --- |
| `{"step": "keep_digits"}` | `{"step": "keep", "kind": "digits"}` | Rewrite stored patterns that use `keep_digits` |

Delete this section when nothing breaks.
-->

## Mapping flow

<!--
One diagram for each mapping flow this PR introduces or changes, each under its own ### heading with one sentence
on when it runs. Use the pattern's words (row, piece, step, field, error), not class names. Keep node labels to a
few words, use <br/> to break lines, and put the details in a short list under the diagram. Keep the init line
above each flowchart: it draws labels as SVG text, so boxes are sized to the text as drawn.

```mermaid
%%{init: {"htmlLabels": false, "flowchart": {"htmlLabels": false, "padding": 20}}}%%
flowchart TD
    A["Source cell<br/>&quot;N/A&quot;"] --> B["blank_if"]
    B --> C{"Blank?"}
    C -- Yes --> D["if_blank_text<br/>fills a default"]
    C -- No --> E["parse_date"]
    E --> F["Typed value,<br/>or a field error"]
```

Delete this section when the PR changes no mapping flow (e.g. a refactor or a dependency bump).
-->

## Changes

<!--
Choose the view that fits each point:

A step's behavior → input and output table

| Input | Settings | Output |
| --- | --- | --- |
| `"AB-123/4"` | `kind: alphanumeric` | `"AB1234"` |
| `"(555) 123-4567"` | `kind: digits` | `"5551234567"` |
| `""` | any | blank, passed through |

Stored JSON → the pattern fragment

```json
{"step": "date_between", "not_before": "today", "not_after": "today+30"}
```

Logic or an algorithm → pseudocode

```text
apply(value)
  if value is blank
    return value
  if value is not a date
    fail not_a_date
  return value shifted by days
```

Runtime control flow → call tree

```text
Loom::run
  Pattern::fromArray
    Pattern::stepClass('add_days')
  AddDaysStep::apply
```

File responsibility or a broad refactor → shallow file tree

```text
src/
├── Steps/       # one class per step
├── Support/     # shared helpers
└── Validation/  # stored-pattern rules
```

What changes, when the surrounding shape already exists → diff, shaped to the topic

```diff
 ParseDateStep
-  date_format: DateFormat
+  date_formats: list<DateFormat>   # tried in order, first match wins
```

Show the whole block instead when most of it is new, when leaving out context would hide ownership or order, or
when the reviewer needs to see the target shape.
-->

## Review

<!--
One row per finding from every review this PR ran, including the ones not applied, in the order the reviews ran:
/code-review and /security-review. Group repeats of one finding into one row that lists every place.

Verified:
- A defect: **Confirmed**, naming the test that failed before the fix, or **Not reproduced** when no failing test
  could prove it.
- A suggestion (a simplification): **Suggestion**, with what was checked, such as every test staying green without
  changing what it asserts.

Outcome: **Fixed** (commit), **Applied** (the user approved it), **Declined** (by the user, with their reason),
**Follow-up** (left for its own PR), or **Not applied** (not reproduced, or it turned a test red).

| # | Review | Finding | Verified | Outcome |
| --- | --- | --- | --- | --- |
| 1 | /code-review | `RoundStep.php:61`: `0.1 + 0.2` rounds up to 0.5 with increment 0.25 | **Confirmed**: `it rounds float noise down` failed first | **Fixed** in `a1b2c3d` |
| 2 | /security-review | `MapStep.php:53`: a map with 10,000 pairs is accepted | **Not reproduced**: `max_map_pairs` rejects it first | **Not applied** |
| 3 | /code-review | `ParseNumberStep.php:70`: `"1.2.3"` with decimal `,` reads as 123 on 0.x too | **Confirmed**: fails on 0.x too | **Follow-up** |

A PR that ran no review replaces the table with one line saying so.
-->

| # | Review | Finding | Verified | Outcome |
| --- | --- | --- | --- | --- |
| 1 | | | | |

## Checks

- [ ] `composer test` (Rector, Pint, Larastan, Pest): <n> passed
- [ ] Coverage stays at 100% (CI "Coverage (100%)")
- [ ] README section, Contents, Errors table and CHANGELOG updated for every step, setting or error key changed
- [ ] Size: <n> changed lines, excluding tests and OpenSpec (target under ~600)

## OpenSpec

<!-- The archived change, and the specs it synced. -->
