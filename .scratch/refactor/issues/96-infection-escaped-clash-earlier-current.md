# Kill Infection escapes in Clash earlier-current fog and Originalrequisite

Status: done
Blocked by:

Search words: Infection, escaped mutants, mutation testing, RehearsalClash, fog, Originalrequisite, gemeinsamerAufbauPuffer

Follow-up to ticket 95 (done at MSI 93.55 / 98 escaped on `main` @ `03ea9d0`). Strengthen characterization tests for remaining escapes that are real assertion gaps — shared-setup fog keeps a 30-minute nachlauf only when current is the earlier fog Technik (`$x !== 30`), and Originalrequisite overlap is only asserted with the later rehearsal as subject so `schnitt($z[0], $z[1], …)` / `$p[0]` degenerates still throw — without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. Prefer killing real weak assertions over chasing equivalent mutants; do not lower minima.

Skip in this ticket (known or treated as unkillable without behaviour change): Response CLI-invisible `header()` (~10), BrettBoard busyTimeout/finalize/close (~6), Db ERRMODE setAttribute, SessionBootstrap mkdir `&&`/`||` race shape, CastInt/SQLite affinity leftovers (DayBoard/CastChange/Call/Scheduler/Helpers), DispositionFreeze ArrayItemRemoval (PDO SQLite param reuse), DayBoard fenster index swaps (equivalent under `schnitt` for interior points), Helpers ConcatOperandRemoval / LessThan / Continue_ (schema allows only one person per role slot; single-entry falsy lists make break≡continue), Kalender Concat/preg leftovers already worked in ticket 89, prior-hotspot Increment/Decrement integer buffer leftovers in Clash/Transition/Call/Guard/Pausen/Scheduler (except the Clash earlier-current fog / Originalrequisite targets above), Transition pairing start-index swaps / LessThanOrEqualTo / `$n = 0→-1` / admission `$a[2]` day-stamp and schnitt index swaps after tickets 93–95, Pausen boundary Continue_/comparisons / LogicalAnd (hard boundaries under current fixtures), Guard loop LessThan (self-compare at `j==i` is inert), Guard Klaus `$minuteStamp` start→end when both share the same calendar day, PersonConstraints CastString (titles stay strings from SQLite), Scheduler `array_fill` start index (implode still yields the same `?` count), Clash `$h`/`$k`/`$x`/`$y` zero→−1 and `$p`/`$z` index swaps under shared-setup fixtures that do not discriminate.

**Where / Problem / Signal:** Coverage is complete, but (1) fog shared-setup characterization only uses the later rehearsal as current, so `$x !== 30 → !== 29` / `!== 31` still zeros the earlier fog nachlauf unnoticed; (2) Originalrequisite clash only uses the later Foto as current, so `schnitt($z[0], $z[0], …)` and `schnitt(…, $p[1], $p[1])` still see overlap when the later start sits inside the earlier window. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization in `RehearsalClashTest` — (1) earlier fog Technik with shared setup and a 20-minute gap to the later probe must throw (kills `$x !== 30` Decrement/IncrementInteger to 29/31, which would drop the 30-minute nachlauf); (2) overlapping Originalrequisite with the earlier Foto as current must throw (kills `schnitt($z[0], $z[1], …)` → `$z[0], $z[0]` and `$p[0]` → `$p[1]` zero-width windows that miss that overlap); raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. No production business-rule or URL changes. Pin: existing Integration suite for RehearsalClash (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — public seams stay. Locality is `tests/Integration/Disposition/RehearsalClashTest.php` plus the Infection ratchet config. Prefer killing real weak assertions; leave true equivalents for later tickets or Housekeeping, never by lowering minima.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **Earlier-current fog 30-minute keep + earlier-current Originalrequisite overlap** (~4 targeted escapes) + ratchet raise from that run.
- **Done when (whole ticket):** escaped count reduced vs the ticket-95 baseline (98 at MSI 93.55) for the targeted mutants; `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 93.55.
- **Decisions:** one merge unit (related assertion gaps in the same Clash helper orientation). Default: no Infection ignore-list. Also records ticket 95 Status done after merge on `main` @ `03ea9d0`.
- **This merge request:** the whole ticket (single part).

### Branch `refactor/96-infection-escaped-clash-earlier-current`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `b7b6f8aeb38d772f51dcea89ebdbd3b6319d939f`.

Delivers ticket 96 (earlier-current fog 30-minute keep + earlier-current Originalrequisite overlap): stronger Integration characterization so `$x !== 30` Decrement/IncrementInteger to 29/31 and Originalrequisite `schnitt` zero-width `$z[1]→$z[0]` / `$p[0]→$p[1]` fail when the earlier rehearsal is current; `infection.json5.dist` minMsi/minCoveredMsi raised **93.55 → 93.81** from full local run (escaped **98 → 94**). Also records ticket 95 Status done after merge on `main` @ `03ea9d0`.

**Checks (Docker):**
- phpunit — OK (346 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- coverage with XDEBUG_MODE=coverage — Lines 100%, .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 93.81 (measured MSI 93.81 / escaped 94 on consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/96-infection-escaped-clash-earlier-current`; after merge, set ticket 96 `Status: done` (single-part ticket; Done when met) and note the merge here.

### Merged on main @ 0623ee4

<!-- continuous-refactoring:comment -->
Merged into `main` at `0623ee4`. Done when met: escaped **98 → 94**, MSI **93.55 → 93.81**, `infection.json5.dist` minima equal measured 93.81, Infection exits 0. Status set to done.
