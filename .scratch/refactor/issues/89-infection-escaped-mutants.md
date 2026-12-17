# Strengthen tests against Infection escaped mutants

Status: done
Blocked by: 88

Search words: Infection, escaped mutants, mutation testing

After Infection adoption (ticket 88), the first full local run left **411 escaped** mutants at MSI 72.94% (100% mutation code coverage). Strengthen assertions so tests catch those faults without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only as far as a fresh full run supports.

Highest escape counts by file (from the adoption run’s text log): RehearsalScheduler (54), DispositionPausen (43), DispositionHelpers (40), RehearsalClash (40), RehearsalTransition (40), DispositionKalender (32), RehearsalCall (31), RehearsalGuard (30). Reproduce with the Docker command in `tests/README.md`; readable detail in `var/infection/infection.log` / `infection.json` after a local run.

**Where / Problem / Signal:** Tests reach the code (coverage complete) but do not notice many planted faults — the gap Infection measures. Prefer characterization tests that pin observable outcomes; do not weaken Infection minima to make the run green.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization tests (and add cases) for classes that dominate the Infection escape log so planted faults fail those tests; raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures after each delivered part. No production business-rule or URL changes. Pin: existing Integration suites for the touched classes (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — the public seams stay (`RehearsalScheduler::apply`, Disposition helpers/Pausen, clash/transition/guard/call, etc.). Locality is tests under `tests/Integration/` plus the Infection ratchet config. Surviving tests: all existing; new assertions characterize outcomes (journal notes, persisted columns, rejection messages, boundary lengths) without mocks of the SUT.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **RehearsalScheduler** (54 escapes): extend `tests/Integration/Disposition/RehearsalSchedulerTest.php` — invalid zeitraum, title trim/length 160, kind/lang/room/production rejection branches, flag columns (`fog`, `order_fixed`, `cues`, `barefoot`, `stunt`, `full_run`, `approved`), wieder status/`previous_status`, override journal exact wording, termin-change journal exact wording, guest_hold release on wieder. Then full Infection run; raise minima to measured scores.
  2. **DispositionPausen + DispositionHelpers** (83): boundary/window and aufruf/nummern characterization.
  3. **RehearsalClash + RehearsalTransition + RehearsalCall + RehearsalGuard** (141).
  4. **Remaining files** (DispositionKalender, ViewHelpers, Response, SessionBootstrap, BrettBoard, …) + final ratchet if still above minima.
- **Done when (whole ticket):** escaped count materially reduced vs the adoption baseline (411 at MSI 72.94); `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 72.94.
- **Decisions:** cut by hotspot file clusters so each merge unit stays one kind of change (stronger characterization) and agent-reviewable (principle: merge request a person can review; AGENTS.md allows larger agent-reviewable units). Default: no Infection ignore-list for equivalent mutants in this ticket — prefer tests; equivalents that remain after honest characterization stay for a later part or Housekeeping, never by lowering minima. Size: 411 escapes → four parts as above.
- **This merge request:** part 1 only (RehearsalScheduler + ratchet raise from that run). Parts 2–4 stay on the ticket.

### Branch `refactor/89-infection-escaped-scheduler`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `294ff7f`.

Delivers ticket 89 **part 1** (RehearsalScheduler): characterization cases in `RehearsalSchedulerTest` (zeitraum, trim/length, kind/lang/room/production, flags, wieder/guest_hold, override and termin-change journal wording, aushang freeze); `infection.json5.dist` minMsi/minCoveredMsi raised **72.94 → 75.77** from full local run (escaped **411 → 368**). Parts 2–4 remain on the ticket. Also records ticket 88 Status done after Driver merge at `c1e7b8d`.

**Checks (Docker):**
- phpunit — OK (216 tests)
- phpstan analyse — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater — OK
- coverage with XDEBUG_MODE=coverage — Lines 100%, .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 75.77

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/89-infection-escaped-scheduler`; after merge, leave ticket 89 open (parts remain) and note the part merged here.

### Part 1 merged

<!-- continuous-refactoring:comment -->
Part 1 (RehearsalScheduler) merged on `main` at `e0e5437` (branch tip `294ff7f` was an ancestor). Ticket stays open for parts 2–4.

### Branch `refactor/89-infection-escaped-pausen-helpers`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `b8a5d20`.

Delivers ticket 89 **part 2** (DispositionPausen + DispositionHelpers): stronger Integration characterization (aufruf/nummern windows, order_fixed boundaries, mask/technik rows, pause gap/message/exact wording, mid-gap aux/mask splits); `infection.json5.dist` minMsi/minCoveredMsi raised **75.77 → 79.99** from full local run (escaped **368 → 304**). Parts 3–4 remain on the ticket. ~19 escapes remain in these two files after honest characterization (equivalents / hard boundaries); left for later parts or Housekeeping, not by lowering minima.

**Checks (Docker):**
- phpunit — OK (243 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater — OK
- coverage with XDEBUG_MODE=coverage — Lines 100%, .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 79.99

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/89-infection-escaped-pausen-helpers`; after merge, leave ticket 89 open (parts 3–4 remain) and note the part merged here.

### Part 2 merged

<!-- continuous-refactoring:comment -->
Part 2 (DispositionPausen + DispositionHelpers) merged on `main` at `54f799c` (prepared tip `b8a5d20` was an ancestor). Ticket stays open for parts 3–4.

### Branch `refactor/89-infection-escaped-clash-guard`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `b599064`.

Delivers ticket 89 **part 3** (RehearsalClash + RehearsalTransition + RehearsalCall + RehearsalGuard): stronger Integration characterization (Technik vorlauf 20-min boundaries, shared-setup production/empty/fog-30, override continue + multi-Vormerkung, Originalrequisite negatives; building/costume/public-passage/Klaus transition gaps; Guard confirmation/stunt/Klaus-11:00/override default; Call journal/guard/troupe/fenster/trim/flags/called); `infection.json5.dist` minMsi/minCoveredMsi raised **79.99 → 85.25**. Part 4 remains on the ticket. ~60 escapes remain in these four files after honest characterization (equivalents / hard boundaries); left for part 4 or Housekeeping.

**Rework after Driver request-changes:** a prior tip had set minima/claim to **85.32 / escaped 223** above a full-run measurement of **MSI 85.25 / escaped 224**. Corrected minima to the measured floor **85.25** (not a weakening for equivalents — Infection can vary by ~1 mutant between runs). Re-verify Infection exit 0 at min 85.25 (that re-verify measured MSI 85.32 / escaped 223; minima stay at 85.25 so the lower observed score cannot fail the gate).

**Checks (Docker):**
- phpunit — OK (292 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater — OK
- coverage with XDEBUG_MODE=coverage — Lines 100% (1059/1059), .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 85.25

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/89-infection-escaped-clash-guard`; after merge, leave ticket 89 open (part 4 remains) and note the part merged here.

### Part 3 merged

<!-- continuous-refactoring:comment -->
Part 3 (RehearsalClash + RehearsalTransition + RehearsalCall + RehearsalGuard) merged on `main` at `a82430a` (prepared tip `b599064` was an ancestor). Ticket stayed open for part 4.

### Branch `refactor/89-infection-escaped-remaining`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `7542532`.

Delivers ticket 89 **part 4** (DispositionKalender + ViewHelpers + Response + SessionBootstrap + BrettBoard + ratchet): stronger characterization (exact UTC `z` minutes, datum/zeitraum format edges including newline/`D` flag and caret/dollar, overnight band + strict schnitt; `h` quote flags and exact `postTo`/`options` markup; Response status via `http_response_code`; Session token length 48, coalesce preserve, `0700` dir, session ini options, save path; BrettBoard Nachtrag end/room change + unchanged); `infection.json5.dist` minMsi/minCoveredMsi raised **85.25 → 89.34** from full local run (escaped **223 → 162**). Whole-ticket Done when is met (material reduction from 411 @ 72.94; Infection exit 0; minima = measured). ~162 leftovers remain after honest characterization (mostly prior-part Clash/Transition/Call/Guard/Pausen/Scheduler equivalents, plus CLI-invisible Response `header()` mutants and CastChange/DayBoard/Lifecycle); leave for Housekeeping, not by lowering minima.

**Checks (Docker):**
- phpunit — OK (307 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater — OK
- coverage with XDEBUG_MODE=coverage — Lines 100% (1059/1059), .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 89.34 (measured MSI 89.34 / escaped 162 on two consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/89-infection-escaped-remaining`; after merge, set ticket 89 `Status: done` (all four parts delivered; whole Done when met) and note the part merged here.

### Part 4 merged

<!-- continuous-refactoring:comment -->
Part 4 (DispositionKalender + ViewHelpers + Response + SessionBootstrap + BrettBoard + ratchet) ff-merged into `main` at `d384dc4` (prepared tip `7542532` was an ancestor). Whole-ticket Done when met: escaped **411 → 162**, MSI **72.94 → 89.34**, minima equal measured. Status set to done. Remaining ~162 escapes (prior-part equivalents plus CastChange/DayBoard/Lifecycle/Response leftovers) continue under a follow-up ticket.
