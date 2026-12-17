# Kill Infection escapes in HTTP raumplan/formpost and Lookups

Status: done
Blocked by:

Search words: Infection, escaped mutants, mutation testing, Raumplan, FormPostHandler, DispositionLookups

Follow-up to ticket 90 (done at MSI 92.43 / 115 escaped after four parts on `main` @ `9570830`). Strengthen characterization tests for remaining escapes that are real assertion gaps — especially HTTP raumplan/form routing and production-language lookup — without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. Prefer killing real weak assertions over chasing equivalent mutants; do not lower minima.

Skip in this ticket (known or treated as unkillable without behaviour change): Response CLI-invisible `header()` (~10), BrettBoard busyTimeout/finalize/close (~6), Db ERRMODE setAttribute, SessionBootstrap mkdir `&&`/`||` race shape, CastInt/SQLite affinity leftovers (DayBoard/CastChange/Call/Scheduler), DispositionFreeze ArrayItemRemoval (PDO SQLite param reuse), DayBoard fenster index swaps (equivalent under `schnitt` for interior points), Clash/Transition/Call/Guard/Pausen/Scheduler/Kalender prior-hotspot leftovers already worked in tickets 89–90.

**Where / Problem / Signal:** Coverage is complete, but several planted faults in HTTP raumplan/formpost and Lookups still pass because tests assert too little (nav label only, single-row raumplan, missing `abdeckung` op, tautological sprache). Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization tests for RaumplanService (multi-row belegung), RaumplanController (`dayPicker` action `/raumplan`), AppFront raumplan body (`Bestätigte Proben`, not only nav `Raumplan`), FormPostHandler besetzung `abdeckung` → `wechselAction`, DispositionLookups production-language fallback when rehearsal language is empty; raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. No production business-rule or URL changes. Pin: existing Integration suites for those classes (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — public seams stay. Locality is tests under `tests/Integration/` plus the Infection ratchet config. Prefer killing real weak assertions; leave true equivalents for later tickets or Housekeeping, never by lowering minima.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **HTTP raumplan/formpost + Lookups sprache** (~5 targeted escapes) + ratchet raise from that run.
- **Done when (whole ticket):** escaped count reduced vs the ticket-90 baseline (115 at MSI 92.43) for the targeted mutants; `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 92.43.
- **Decisions:** one merge unit (small assertion-gap cluster). Default: no Infection ignore-list. Also records ticket 90 Status done after part 4 on `main` @ `9570830`.
- **This merge request:** the whole ticket (single part).


### Branch `refactor/91-infection-escaped-http-lookups`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `d02661bd1a42aee3c614c67787f0fa97a7cde5d5`.

Delivers ticket 91 (HTTP raumplan/formpost + Lookups sprache): stronger Integration characterization (multi-row `belegungAm`, RaumplanController `dayPicker` action `/raumplan`, AppFront body `Bestätigte Proben` + Front-Probe row, FormPostHandler `abdeckung` → `wechselAction` with cover row, production-language sprache fallback `de`); `infection.json5.dist` minMsi/minCoveredMsi raised **92.43 → 92.76** from full local run (escaped **115 → 110**). Also records ticket 90 Status done after part 4 on `main` @ `9570830`.

**Checks (Docker):**
- phpunit — OK (334 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- coverage with XDEBUG_MODE=coverage — Lines 100% (1059/1059), .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 92.76 (measured MSI 92.76 / escaped 110 on two consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/91-infection-escaped-http-lookups`; after merge, set ticket 91 `Status: done` (single-part ticket; Done when met) and note the merge here.

### Merged — ticket done

<!-- continuous-refactoring:comment -->
Branch tip `d02661b` is an ancestor of `main` @ `f7e8e01` (Driver round; work landed with prepare/docs commits through `f7e8e01`). Whole-ticket Done when met: escaped **115 → 110**, MSI **92.43 → 92.76**, Infection exits 0, minima equal measured and ≥ 92.43. Status set to done. Remaining ~110 escapes continue under a follow-up ticket.
