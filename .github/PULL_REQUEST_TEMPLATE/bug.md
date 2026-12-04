<!--
A bug fix. Show the reviewer how the bug happens, where in the code it starts, and what happens now, in that order.
Skip the preamble and keep prose brief.
Pick the smallest view that makes each point clear, and place it next to the short text it supports.
Keep only the calls, files, settings, and boundaries the reviewer needs to see the bug and believe the fix.
Delete any section that doesn't apply, along with these comments.

Use when 0.x already does the wrong thing before this PR. New behavior, refactors and tooling use story.md.
Open this template with ?template=bug.md on the compare URL. From a script or agent, copy it to a file, fill it in,
and pass it to `gh pr create --body-file`: `--template` only works in an interactive editor.
-->

**Story:** STRY0000000 · **Introduced by:** <PR or commit, or "unknown"> · **Found by:** <a host app, a report, CI, review>

## Summary

<!-- A few sentences: what goes wrong, for which patterns or inputs, and what this PR changes. -->

## Failure cases

<!--
Every distinct way the bug shows up, not only the first one found. Vary what can vary: the cell's type (text, int,
float, bool, date, blank), where the step sits (a piece's flow or the field's flow), the step's settings, the
locale or timezone, and the stored JSON (missing settings, old shapes). Include the nearby case that still works,
when it shows where the bug's edge is.

One row per case. Before is what Loom actually returns (the value, or the field error's message). After is what it
returns now.

| # | Scenario | Before | After |
| --- | --- | --- | --- |
| 1 | `parse_number` with decimal `,` on `"1.234,5"` | `1.2345` | `1234.5` |
| 2 | The same on a NumericCell `1234.5` | `1234.5` | Unchanged |
| 3 | `"1.234.5"` with decimal `,` | `12345` | Field error: `"1.234.5" isn't a number` |

Give a case its own ### heading and numbered steps only when a row can't hold its setup.
-->

| # | Scenario | Before | After |
| --- | --- | --- | --- |
| 1 | | | |

## Trigger

<!--
The path from the entry point to the line that goes wrong, with file paths. Mark the step where it breaks, and say
which failure cases take this path. Choose the view that fits:

Runtime control flow → call tree

```text
Loom::run (src/Loom.php)
  ParseNumberStep::apply (src/Steps)
    read
      str_replace([$thousands, ' '], '', $text)    ← cases 1 and 3: drops every separator
```

Logic or an algorithm → pseudocode

```text
strip thousands separators anywhere in the text   ← though they only belong between digit groups
read the rest as a number
```
-->

## Root cause

<!-- One or two sentences: why that step is wrong. The cause, not the symptom. -->

## Fix

<!--
What changes, as a diff shaped to the topic: the call tree, the pseudocode, or the code itself. Show the whole
block instead when most of it is new.

```diff
 ParseNumberStep::read
-  remove every thousands separator
+  remove a thousands separator only between groups of three digits
+  otherwise fail not_a_number
```
-->

## Breaking changes

<!--
A fix that changes the result for stored patterns some callers may rely on: what changes and what they need to do.
Each one is also under Breaking in CHANGELOG.md. Delete this section when nothing breaks.
-->

## Proof

<!--
One regression test per failure case that can be tested. Each one fails without the fix and passes here: say how
you saw it fail. Name a case that has no test, and why.

- [x] `tests/Steps/ParseNumberStepTest.php` › `it reads a comma decimal with dot thousands`: case 1
-->

- [ ] `tests/...Test.php` › `it ...`: covers case <n>, fails without the fix with `<message>`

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

A PR that ran no review replaces the table with one line saying so.
-->

| # | Review | Finding | Verified | Outcome |
| --- | --- | --- | --- | --- |
| 1 | | | | |

## Checks

- [ ] `composer test` (Rector, Pint, Larastan, Pest): <n> passed
- [ ] Coverage stays at 100% (CI "Coverage (100%)")
- [ ] CHANGELOG updated
- [ ] Size: <n> changed lines, excluding tests and OpenSpec (target under ~600)

## OpenSpec

<!-- The archived change and the specs it synced, or delete this section when the fix changed no spec. -->
