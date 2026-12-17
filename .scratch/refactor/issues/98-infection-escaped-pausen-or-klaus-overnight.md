# Kill Infection escapes in Pausen LogicalAnd and Klaus overnight weekday

Status: done
Blocked by:

Search words: Infection, escaped mutants, mutation testing, DispositionPausen, LogicalAnd, RehearsalGuard, Klaus, minuteStamp, overnight

Follow-up to ticket 97 (done at MSI 94.08 / 90 escaped on `main` @ `8b81599`). Strengthen characterization tests for remaining escapes that are real assertion gaps — pause-gap check uses `&&` so a later non-overlapping auxiliary wrongly clears a short-gap warn when mutated to `||`; Klaus weekday uses `$aa[1]` so an overnight Monday-morning probe ending Tuesday still needs approval when `$aa[1] → $aa[2]` would look up Tuesday — without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. Prefer killing real weak assertions over chasing equivalent mutants; do not lower minima.

Skip in this ticket (known or treated as unkillable without behaviour change): Response CLI-invisible `header()` (~10), BrettBoard busyTimeout/finalize/close (~6), Db ERRMODE setAttribute, SessionBootstrap mkdir `&&`/`||` race shape, CastInt/SQLite affinity leftovers (DayBoard/CastChange/Call/Scheduler/Helpers), DispositionFreeze ArrayItemRemoval (PDO SQLite param reuse), DayBoard fenster index swaps (equivalent under `schnitt` for interior points), Helpers ConcatOperandRemoval / LessThan / Continue_ (schema allows only one person per role slot; single-entry falsy lists make break≡continue), Kalender Concat/preg leftovers already worked in ticket 89, prior-hotspot Increment/Decrement integer buffer leftovers in Clash/Transition/Call/Guard/Pausen/Scheduler (except the Pausen LogicalAnd and Guard Klaus `$minuteStamp` targets above), Transition pairing start-index swaps / LessThanOrEqualTo / `$n = 0→-1` / admission `$a[2]` day-stamp and schnitt index swaps after tickets 93–95, Pausen day-window Continue_/comparisons / `$size = 0→-1` / overlap index and boundary comparisons (hard under current overlap algebra), Guard loop LessThan (self-compare at `j==i` is inert), Guard DoppelEinsatz `$aa[1]/$bb[1]→$aa[0]/$bb[0]` schnitt person-as-minute under overlapping fensters (still overlaps), PersonConstraints CastString (titles stay strings from SQLite), Scheduler `array_fill` start index (implode still yields the same `?` count), Clash `$h`/`$k`/`$x`/`$y` zero→−1 and `$p`/`$z` index swaps under shared-setup fixtures that do not discriminate.

**Where / Problem / Signal:** Coverage is complete, but (1) pause characterization never pairs a short role-block gap with a later same-person auxiliary outside the gap, so `$t[0] < $b && $t[1] > $a` → `||` still clears the warn; (2) Klaus Monday-morning fixtures end the same calendar day, so `$minuteStamp = $aa[1] * 60 → $aa[2] * 60` keeps `gmdate('N') == 1`. Observable behaviour stays the same (Geschäftsregeln: overnight probes allowed; Klaus before 11:00 on Mondays needs `approved`).

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization in `DispositionPausenTest` and `RehearsalGuardTest` — (1) short gap between role blocks (<30 min) plus a later same-person auxiliary that does not overlap the gap must still warn (kills Pausen LogicalAnd `&&` → `||`, which treats the later window as filling the gap); (2) Klaus Monday morning overnight probe (start before 11:00 Monday, end after midnight Tuesday) without `approved` must throw (kills Guard `$minuteStamp = $aa[1] * 60 → $aa[2] * 60`, which reads Tuesday); raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. No production business-rule or URL changes. Pin: existing Integration suites for DispositionPausen and RehearsalGuard (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — public seams stay. Locality is `tests/Integration/Disposition/DispositionPausenTest.php`, `tests/Integration/Disposition/RehearsalGuardTest.php`, plus the Infection ratchet config. Prefer killing real weak assertions; leave true equivalents for later tickets or Housekeeping, never by lowering minima.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **Pausen later-aux LogicalAnd + Klaus overnight weekday** (~2 targeted escapes) + ratchet raise from that run.
- **Done when (whole ticket):** escaped count reduced vs the ticket-97 baseline (90 at MSI 94.08) for the targeted mutants; `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 94.08.
- **Decisions:** one merge unit (two remaining real assertion gaps after ticket 97). Default: no Infection ignore-list. Also records ticket 97 Status done after merge on `main` @ `8b81599`.
- **This merge request:** the whole ticket (single part).

### Branch `refactor/98-infection-escaped-pausen-or-klaus-overnight`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `825ed4ecb752da2aa4a675dc183a404e12e8acf0`.

Delivers ticket 98 (Pausen later-aux LogicalAnd + Klaus overnight weekday): stronger Integration characterization so DispositionPausen LogicalAnd `&&` → `||` and Guard Klaus `$minuteStamp = $aa[1] * 60 → $aa[2] * 60` fail; `infection.json5.dist` minMsi/minCoveredMsi raised **94.08 → 94.21** from full local run (escaped **90 → 88**). Also records ticket 97 Status done after merge on `main` @ `8b81599`.

**Checks (Docker):**
- phpunit — OK (352 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- coverage with XDEBUG_MODE=coverage — Lines 100%, .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 94.21 (measured MSI 94.21 / escaped 88 on consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/98-infection-escaped-pausen-or-klaus-overnight`; after merge, set ticket 98 `Status: done` (single-part ticket; Done when met) and note the merge here.

### Merged on main @ fc4e129

<!-- continuous-refactoring:comment -->
Merged into `main` at `fc4e129`. Done when met: escaped **90 → 88**, MSI **94.08 → 94.21**, `infection.json5.dist` minima equal measured 94.21, Infection exits 0. Status set to done.
