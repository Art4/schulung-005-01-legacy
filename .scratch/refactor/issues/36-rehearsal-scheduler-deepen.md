# Deepen RehearsalScheduler by splitting the Termin lifecycle

Status: ready-for-agent
Blocked by:

Where: `src/RehearsalScheduler.php` — `apply()` (from line 14), the body gathered in ticket 31 from `DispositionController::terminAction`.

Problem: Absagen, Wiederansetzen, Vormerken/Bestätigen and journal/publication side effects still sit in one method. PHPMD at default limits reports cyclomatic complexity 33 and NPath well above 200 on `apply` (thresholds 10 / 200). The extract moved the seam; the module is still shallow relative to the Termin rules it hides.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (Termin lifecycle / Bestätigung in Geschäftsregeln) — evidence: `src/RehearsalScheduler.php:14`. Continues ticket 31. Hot spot behind `src/mvc.php` in recent history.

Observable behaviour of the application stays the same; this is structure only.
