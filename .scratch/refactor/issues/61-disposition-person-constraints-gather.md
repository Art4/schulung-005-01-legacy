# Gather Gast-Absage and Auxiliary overlap checks behind one module

Status: ready-for-agent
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
