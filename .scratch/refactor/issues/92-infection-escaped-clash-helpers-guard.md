# Kill Infection escapes in Clash, Guard dual-person, and Transition passage

Status: done
Blocked by:

Search words: Infection, escaped mutants, mutation testing, RehearsalClash, RehearsalGuard, RehearsalTransition

Follow-up to ticket 91 (done at MSI 92.76 / 110 escaped on `main` @ `f7e8e01`). Strengthen characterization tests for remaining escapes that are real assertion gaps — especially Originalrequisite / shared-setup operator precedence in RehearsalClash, overlapping different people in RehearsalGuard, and same-room public-passage transitions — without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. Prefer killing real weak assertions over chasing equivalent mutants; do not lower minima.

Skip in this ticket (known or treated as unkillable without behaviour change): Response CLI-invisible `header()` (~10), BrettBoard busyTimeout/finalize/close (~6), Db ERRMODE setAttribute, SessionBootstrap mkdir `&&`/`||` race shape, CastInt/SQLite affinity leftovers (DayBoard/CastChange/Call/Scheduler/Helpers), DispositionFreeze ArrayItemRemoval (PDO SQLite param reuse), DayBoard fenster index swaps (equivalent under `schnitt` for interior points), Helpers ConcatOperandRemoval / LessThan / Continue_ under one-cast-per-role and single-entry lists (equivalents), Kalender Concat/preg leftovers already worked in ticket 89, prior-hotspot Increment/Decrement integer buffer leftovers in Clash/Transition/Call/Guard/Pausen/Scheduler, Pausen boundary Continue_/comparisons left as hard boundaries.

**Where / Problem / Signal:** Coverage is complete, but several planted faults still pass because tests never exercise the discriminating case (non-F subject with `photo_original`, T vs non-T shared setup string, two different people overlapping, same-room public passage). Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization tests for RehearsalClash (non-F rehearsal with `photo_original` must not reserve the prop against an overlapping F; T vs non-T with the same setup string must keep Technik buffers), RehearsalGuard (two different people overlapping in one probe stay allowed), RehearsalTransition (same room with `public_passage` must not add Durchgang minutes); raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. No production business-rule or URL changes. Pin: existing Integration suites for those classes (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — public seams stay. Locality is tests under `tests/Integration/Disposition/` plus the Infection ratchet config. Prefer killing real weak assertions; leave true equivalents for later tickets or Housekeeping, never by lowering minima.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **Clash + Guard dual-person + Transition same-room passage** (~4 targeted escapes) + ratchet raise from that run.
- **Done when (whole ticket):** escaped count reduced vs the ticket-91 baseline (110 at MSI 92.76) for the targeted mutants; `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 92.76.
- **Decisions:** one merge unit (small assertion-gap cluster). Default: no Infection ignore-list. Also records ticket 91 Status done after merge on `main` @ `f7e8e01`.
- **This merge request:** the whole ticket (single part).

### Branch `refactor/92-infection-escaped-clash-helpers-guard`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `d5256de529e25cebc097b68981d5ea0567617ec1`.

Delivers ticket 92 (Clash + Guard dual-person + Transition same-room passage): stronger Integration characterization (non-F `photo_original` subject does not reserve prop; T vs non-T shared setup string keeps Technik buffer; overlapping different people allowed; same-room public passage allows a 4-minute gap); `infection.json5.dist` minMsi/minCoveredMsi raised **92.76 → 93.09** from full local run (escaped **110 → 105**). Also records ticket 91 Status done after merge on `main` @ `f7e8e01`.

**Checks (Docker):**
- phpunit — OK (338 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- coverage with XDEBUG_MODE=coverage — Lines 100% (1059/1059), .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 93.09 (measured MSI 93.09 / escaped 105 on two consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/92-infection-escaped-clash-helpers-guard`; after merge, set ticket 92 `Status: done` (single-part ticket; Done when met) and note the merge here.

### Merged — ticket done

<!-- continuous-refactoring:comment -->
Branch tip `d5256de` is an ancestor of `main` @ `34a942b` (Driver round; work landed with prepare/docs commits through `34a942b`). Whole-ticket Done when met: escaped **110 → 105**, MSI **92.76 → 93.09**, Infection exits 0, minima equal measured and ≥ 92.76. Status set to done. Remaining ~105 escapes continue under a follow-up ticket.

