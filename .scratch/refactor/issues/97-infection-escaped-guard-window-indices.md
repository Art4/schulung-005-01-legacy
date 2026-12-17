# Kill Infection escapes in Guard window and role-index swaps

Status: done
Blocked by:

Search words: Infection, escaped mutants, mutation testing, RehearsalGuard, auxiliary, guest_hold, DoppelEinsatz, overlappingAuxiliary, hasOpenGastAbsage

Follow-up to ticket 96 (done at MSI 93.81 / 94 escaped on `main` @ `0623ee4`). Strengthen characterization tests for remaining escapes that are real assertion gaps — Guard passes person id as the window start when `$aa[1]` is mutated to `$aa[0]`, so an earlier non-overlapping auxiliary or guest_hold still looks like a hit (`b > personId`); dual-role DoppelEinsatz only uses distinct scene strings, so `$bb[4] → $bb[5]` (role→scene) still sees `1 != '2'` — without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. Prefer killing real weak assertions over chasing equivalent mutants; do not lower minima.

Skip in this ticket (known or treated as unkillable without behaviour change): Response CLI-invisible `header()` (~10), BrettBoard busyTimeout/finalize/close (~6), Db ERRMODE setAttribute, SessionBootstrap mkdir `&&`/`||` race shape, CastInt/SQLite affinity leftovers (DayBoard/CastChange/Call/Scheduler/Helpers), DispositionFreeze ArrayItemRemoval (PDO SQLite param reuse), DayBoard fenster index swaps (equivalent under `schnitt` for interior points), Helpers ConcatOperandRemoval / LessThan / Continue_ (schema allows only one person per role slot; single-entry falsy lists make break≡continue), Kalender Concat/preg leftovers already worked in ticket 89, prior-hotspot Increment/Decrement integer buffer leftovers in Clash/Transition/Call/Guard/Pausen/Scheduler (except the Guard `$aa[1]` / `$bb[4]` targets above), Transition pairing start-index swaps / LessThanOrEqualTo / `$n = 0→-1` / admission `$a[2]` day-stamp and schnitt index swaps after tickets 93–95, Pausen boundary Continue_/comparisons / LogicalAnd (hard boundaries under current fixtures), Guard loop LessThan (self-compare at `j==i` is inert), Guard Klaus `$minuteStamp` start→end when both share the same calendar day, Guard DoppelEinsatz `$aa[1]/$bb[1]→$aa[0]/$bb[0]` schnitt person-as-minute under overlapping fensters (still overlaps), PersonConstraints CastString (titles stay strings from SQLite), Scheduler `array_fill` start index (implode still yields the same `?` count), Clash `$h`/`$k`/`$x`/`$y` zero→−1 and `$p`/`$z` index swaps under shared-setup fixtures that do not discriminate.

**Where / Problem / Signal:** Coverage is complete, but (1) auxiliary and open-Gast checks only assert the overlapping reject, so `$aa[1] → $aa[0]` still “overlaps” any earlier booking whose end is after the person id; (2) DoppelEinsatz uses scenes `'1'`/`'2'` with roles 1/2, so comparing role to the other slot’s scene still differs. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization in `RehearsalGuardTest` — (1) earlier non-overlapping auxiliary (e.g. 08:00–09:00) with a 10:00–11:00 probe must allow (kills overlappingAuxiliary `$aa[1] → $aa[0]`, which treats person id as `from` and still intersects any later-day band); (2) earlier non-overlapping open guest_hold must allow on a later probe (kills hasOpenGastAbsage `$aa[1] → $aa[0]`, where `b > personId` stays true); (3) overlapping dual-role Einsätze that share the same scene string must throw (kills `$bb[4] → $bb[5]`, where role id `1` loosely equals scene `'1'`); raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. No production business-rule or URL changes. Pin: existing Integration suite for RehearsalGuard (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — public seams stay. Locality is `tests/Integration/Disposition/RehearsalGuardTest.php` plus the Infection ratchet config. Prefer killing real weak assertions; leave true equivalents for later tickets or Housekeeping, never by lowering minima.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **Guard earlier-window allow + same-scene dual role** (~3 targeted escapes) + ratchet raise from that run.
- **Done when (whole ticket):** escaped count reduced vs the ticket-96 baseline (94 at MSI 93.81) for the targeted mutants; `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 93.81.
- **Decisions:** one merge unit (related assertion gaps in Guard person-window indexing). Default: no Infection ignore-list. Also records ticket 96 Status done after merge on `main` @ `0623ee4`.
- **This merge request:** the whole ticket (single part).

### Branch `refactor/97-infection-escaped-guard-window-indices`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `058151b6c673591b513cc5ebf8bf38ce9014c767`.

Delivers ticket 97 (Guard earlier-window allow + same-scene / empty-scene dual role): stronger Integration characterization so overlappingAuxiliary / hasOpenGastAbsage `$aa[1] → $aa[0]` and DoppelEinsatz `$bb[4] → $bb[5]` / `$aa[4] → $aa[5]` fail; `infection.json5.dist` minMsi/minCoveredMsi raised **93.81 → 94.08** from full local run (escaped **94 → 90**). Also records ticket 96 Status done after merge on `main` @ `0623ee4`.

**Checks (Docker):**
- phpunit — OK (350 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- coverage with XDEBUG_MODE=coverage — Lines 100%, .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 94.08 (measured MSI 94.08 / escaped 90 on consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/97-infection-escaped-guard-window-indices`; after merge, set ticket 97 `Status: done` (single-part ticket; Done when met) and note the merge here.

### Merged on main @ 8b81599

<!-- continuous-refactoring:comment -->
Merged into `main` at `8b81599`. Done when met: escaped **94 → 90**, MSI **93.81 → 94.08**, `infection.json5.dist` minima equal measured 94.08, Infection exits 0. Status set to done.
