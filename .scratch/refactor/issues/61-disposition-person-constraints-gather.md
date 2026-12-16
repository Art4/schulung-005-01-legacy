# Gather Gast-Absage and Auxiliary overlap checks behind one module

Status: done
Blocked by:

Where: `src/RehearsalGuard.php` — `assertKeineAuxiliaryKollision` / `assertKeineOffeneGastAbsage` (from line 119); and `src/DayBoard.php` — the same-named private helpers on Zusatzbestellung (from line 80). Ticket 39 deepened Guard Personen checks; ticket 56 split DayBoard `zusatz` collision bodies; both still own nearly the same `guest_hold` and `auxiliary` overlap rules.

Problem: Open Gast-Absage and Zusatzbestellung overlap are one domain concern, but a rule change means editing two transitional modules and keeping their SQL shapes aligned by hand. What changes together lives apart; the Prüflogik and Tagesplan edges each hide a copy. Continues tickets 39 and 56.

Signal: Missing locality (same Absage / Auxiliary rules in Guard and DayBoard) and Domain criticality (Gastabsage / Zusatzbestellung in Geschäftsregeln). Leverage: both `pruef` and Tagesplan `zusatz` call the rules. Low risk: one new module both call through; public `assertAllowed` / `apply` stay.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 60 and 62 in one merge unit (same Disposition leftover surface; larger merge unit). See ticket 60 for the full plan text (`DispositionList` view-read gather, `DispositionPersonConstraints` extract, `RehearsalTransition` extract). This merge request delivers the whole of tickets 60, 61 and 62.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/60-62-disposition-deepen` delivers tickets 60, 61 and 62 together.

Tip: `35f4dd19b0554cbf04ceaac2e7c981cc4c7fe03f` (structure tip; use git rev-parse)

See ticket 60 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/60-62-disposition-deepen, then set tickets 60-62 Status: done.

### Merged

Branch `refactor/60-62-disposition-deepen` merged into `main` (local ff-only).
