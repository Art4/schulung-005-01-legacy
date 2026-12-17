# Kill Infection escapes in Pausen overlap end-index

Status: ready-for-agent
Blocked by:

Search words: Infection, escaped mutants, mutation testing, DispositionPausen, overlap, auxiliary, DecrementInteger, t[1], gap cover

Follow-up to ticket 98 (done at MSI 94.21 / 88 escaped on `main` @ `fc4e129`). Strengthen characterization tests for remaining escapes that are real assertion gaps — pause-gap overlap uses `$t[1] > $a` so `$t[1] → $t[0]` skips an auxiliary that starts at the gap and covers it (or starts before the gap and leaves under 30 minutes free), turning a deserved warn into silence — without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. Prefer killing real weak assertions over chasing equivalent mutants; do not lower minima.

Skip in this ticket (known or treated as unkillable without behaviour change): Response CLI-invisible `header()` (~10), BrettBoard busyTimeout/finalize/close (~6), Db ERRMODE setAttribute, SessionBootstrap mkdir `&&`/`||` race shape, CastInt/SQLite affinity leftovers (DayBoard/CastChange/Call/Scheduler/Helpers), DispositionFreeze ArrayItemRemoval (PDO SQLite param reuse), DayBoard fenster index swaps (equivalent under `schnitt` for interior points), Helpers ConcatOperandRemoval / LessThan / Continue_ (schema allows only one person per role slot; single-entry falsy lists make break≡continue), Kalender Concat/preg leftovers already worked in ticket 89, prior-hotspot Increment/Decrement integer buffer leftovers in Clash/Transition/Call/Guard/Pausen/Scheduler (except the Pausen overlap `$t[1]` target above), Transition pairing start-index swaps / LessThanOrEqualTo / `$n = 0→-1` / admission `$a[2]` day-stamp and schnitt index swaps after tickets 93–95, Pausen day-window Continue_/comparisons / `$size = 0→-1` / boundary `<`/`>` on the overlap predicate (hard under current overlap algebra; half-cover aux still leaves ≥30 free so `$t[1]→$t[0]` stays silent), Guard loop LessThan (self-compare at `j==i` is inert), Guard DoppelEinsatz `$aa[1]/$bb[1]→$aa[0]/$bb[0]` schnitt person-as-minute under overlapping fensters (still overlaps), PersonConstraints CastString (titles stay strings from SQLite), Scheduler `array_fill` start index (implode still yields the same `?` count), Clash `$h`/`$k`/`$x`/`$y` zero→−1 and `$p`/`$z` index swaps under shared-setup fixtures that do not discriminate, Clash raumPuffer non-T `0→-1` (narrows the compared window and escapes allow/reject pairs that already abut).

**Where / Problem / Signal:** Coverage is complete, but pause characterization that expects a warn never uses an auxiliary starting at (or before) the gap that consumes enough free time to leave under 30 minutes — existing widen tests use a half-cover that still leaves 30 free either way, so `$t[1] → $t[0]` still passes. Observable behaviour stays the same (Geschäftsregel: 30-minute continuous pause between role blocks after subtracting overlapping aux/mask windows).

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization in `DispositionPausenTest` — (1) role blocks with a ≥30-minute gap whose overlapping auxiliary starts at the gap and covers it entirely must warn (kills Pausen DecrementInteger `$t[1] → $t[0]` on the overlap predicate, which skips that aux and treats the raw gap as free); (2) a ≥30-minute gap with an auxiliary that starts before the gap and leaves under 30 minutes free after it must warn (same mutant: `$t[0] > $a` is false when the aux starts before `a`); raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. No production business-rule or URL changes. Pin: existing Integration suite for DispositionPausen (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — public seams stay. Locality is `tests/Integration/Disposition/DispositionPausenTest.php` plus the Infection ratchet config. Prefer killing real weak assertions; leave true equivalents for later tickets or Housekeeping, never by lowering minima.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **Pausen full-cover and before-gap overlap end-index** (~1 targeted escape, two fixtures) + ratchet raise from that run.
- **Done when (whole ticket):** escaped count reduced vs the ticket-98 baseline (88 at MSI 94.21) for the targeted mutant; `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 94.21.
- **Decisions:** one merge unit (related assertion gaps for the same overlap index). Default: no Infection ignore-list. Also records ticket 98 Status done after merge on `main` @ `fc4e129`.
- **This merge request:** the whole ticket (single part).

### Branch `refactor/99-infection-escaped-pausen-overlap-end-index`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `996130636eec08e88ab0706e27919f3e164cc5b7`.

Delivers ticket 99 (Pausen full-cover and before-gap overlap end-index): stronger Integration characterization so DispositionPausen DecrementInteger `$t[1] → $t[0]` on the overlap predicate fails; `infection.json5.dist` minMsi/minCoveredMsi raised **94.21 → 94.27** from full local run (escaped **88 → 87**). Also records ticket 98 Status done after merge on `main` @ `fc4e129`.

**Checks (Docker):**
- phpunit — OK (354 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater — OK
- coverage with XDEBUG_MODE=coverage — Lines 100%, .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 94.27 (measured MSI 94.27 / escaped 87 on consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/99-infection-escaped-pausen-overlap-end-index`; after merge, set ticket 99 `Status: done` (single-part ticket; Done when met) and note the merge here.
