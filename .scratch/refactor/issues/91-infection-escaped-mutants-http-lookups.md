# Kill Infection escapes in HTTP raumplan/formpost and Lookups

Status: ready-for-agent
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

