# Deepen RehearsalCall by splitting the Bestellung operations

Status: ready-for-agent
Blocked by:

Where: `src/RehearsalCall.php` — `apply()` (from line 14), the body gathered in ticket 33 from `DispositionController::aufrufAction`.

Problem: Einsatz, Aufnahme, Nachbestellen and Gruppenausnahme still branch in one method. PHPMD at default limits reports cyclomatic complexity 26 and NPath 1596 on `apply` (thresholds 10 / 200). Publication freeze helpers already sit beside it; the Bestellung path itself is still one dense block.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (Bestellung / Veröffentlichung in Geschäftsregeln) — evidence: `src/RehearsalCall.php:14`. Continues ticket 33. Same Disposition hot spot as ticket 36.

Observable behaviour of the application stays the same; this is structure only.
