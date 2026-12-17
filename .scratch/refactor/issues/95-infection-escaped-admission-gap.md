# Kill Infection escapes in public-passage admission 12-minute gap

Status: done
Blocked by:

Search words: Infection, escaped mutants, mutation testing, RehearsalTransition, admission, oeffentlicherDurchgangMinuten, public_passage

Follow-up to ticket 94 (done at MSI 93.35 / 101 escaped on `main` @ `5058d71`). Strengthen characterization tests for remaining escapes that are real assertion gaps — public-passage admission raises the gap to 12 minutes (`$n = 12`) but tests only allow at exactly 12, so `12 → 11` still passes; admission-overlap window `$a[2] + 5` likewise lacks a boundary that discriminates `+4` / `+6` — without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. Prefer killing real weak assertions over chasing equivalent mutants; do not lower minima.

Skip in this ticket (known or treated as unkillable without behaviour change): Response CLI-invisible `header()` (~10), BrettBoard busyTimeout/finalize/close (~6), Db ERRMODE setAttribute, SessionBootstrap mkdir `&&`/`||` race shape, CastInt/SQLite affinity leftovers (DayBoard/CastChange/Call/Scheduler/Helpers), DispositionFreeze ArrayItemRemoval (PDO SQLite param reuse), DayBoard fenster index swaps (equivalent under `schnitt` for interior points), Helpers ConcatOperandRemoval / LessThan / Continue_ (schema allows only one person per role slot; single-entry falsy lists make break≡continue), Kalender Concat/preg leftovers already worked in ticket 89, prior-hotspot Increment/Decrement integer buffer leftovers in Clash/Transition/Call/Guard/Pausen/Scheduler (except the admission thresholds targeted above), Transition pairing start-index swaps / LessThanOrEqualTo after tickets 93–94, Pausen boundary Continue_/comparisons / LogicalAnd (hard boundaries under current fixtures), Guard loop LessThan (self-compare at `j==i` is inert), PersonConstraints CastString (titles stay strings from SQLite), Scheduler `array_fill` start index (implode still yields the same `?` count), `$minuteStamp = $a[2] * 60` day lookup when start and end share a calendar day, `$a[2]`→`$a[1]`/`$a[3]` schnitt index swaps that still overlap typical admission fixtures.

**Where / Problem / Signal:** Coverage is complete, but (1) admission allow uses exactly 12 minutes and the overlapping-admission reject uses 5, so `12 → 11` still passes both; (2) admission fixtures overlap a wide post-end window, so `$a[2] + 5 → +4` / `+6` keeps the same overlap verdict. Observable behaviour stays the same (Geschäftsregel: öffentlicher Durchgang 5 Min, während Einlassfenster 12 Min).

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization in `RehearsalTransitionTest` — (1) public-passage with overlapping admission and an 11-minute gap must throw (kills `oeffentlicherDurchgangMinuten` DecrementInteger `12 → 11`); (2) admission that starts exactly four minutes after the earlier end, with an 11-minute gap, must throw (kills `$a[2] + 5 → +4`, which misses that overlap and falls back to 5); (3) admission that starts exactly five minutes after the earlier end must leave the five-minute allow path intact (kills `$a[2] + 5 → +6`, which would falsely raise to 12); raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. No production business-rule or URL changes. Pin: existing Integration suite for RehearsalTransition (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — public seams stay. Locality is `tests/Integration/Disposition/RehearsalTransitionTest.php` plus the Infection ratchet config. Prefer killing real weak assertions; leave true equivalents for later tickets or Housekeeping, never by lowering minima.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **Admission 11-minute reject + +5 window boundaries** (~3 targeted escapes) + ratchet raise from that run.
- **Done when (whole ticket):** escaped count reduced vs the ticket-94 baseline (101 at MSI 93.35) for the targeted mutants; `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 93.35.
- **Decisions:** one merge unit (related assertion gaps in the same public-passage admission helper). Default: no Infection ignore-list. Also records ticket 94 Status done after merge on `main` @ `5058d71`.
- **This merge request:** the whole ticket (single part).

### Branch `refactor/95-infection-escaped-admission-gap`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `51be169fa3427995cb3f85a8a37b291a27aeafdd`.

Delivers ticket 95 (admission 11-minute reject + +5 window boundaries): stronger Integration characterization so `oeffentlicherDurchgangMinuten` DecrementInteger `12 → 11` and admission-overlap `$a[2] + 5 → +4` / `+6` fail; `infection.json5.dist` minMsi/minCoveredMsi raised **93.35 → 93.55** from full local run (escaped **101 → 98**). Also records ticket 94 Status done after merge on `main` @ `5058d71`.

**Checks (Docker):**
- phpunit — OK (344 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- coverage with XDEBUG_MODE=coverage — Lines 100%, .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 93.55 (measured MSI 93.55 / escaped 98 on consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/95-infection-escaped-admission-gap`; after merge, set ticket 95 `Status: done` (single-part ticket; Done when met) and note the merge here.

### Merged on main @ 03ea9d0

<!-- continuous-refactoring:comment -->
Merged into `main` at `03ea9d0`. Done when met: escaped **101 → 98**, MSI **93.35 → 93.55**, `infection.json5.dist` minima equal measured 93.55, Infection exits 0. Status set to done.
