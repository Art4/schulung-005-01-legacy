# Deepen DispositionHelpers by splitting nummern and pausen

Status: ready-for-agent
Blocked by:

Where: `src/DispositionHelpers.php` — `nummern()` (from line 49) and `pausen()` (from line 120), gathered in ticket 35 from `dispo.php`.

Problem: Person-slot expansion and pause warnings are still long methods with short names inside the helpers module. PHPMD at default limits reports cyclomatic complexity 23 / NPath 22212 on `nummern` and complexity 14 / NPath 296 on `pausen` (thresholds 10 / 200). Ticket 35 deferred splitting them when extracting the wrappers.

Signal: Understandability (PHPMD codesize at default limits) and Missing locality (slot expansion still hard to change beside the thin helpers) — evidence: `src/DispositionHelpers.php:49`, `:120`. Continues ticket 35.

Observable behaviour of the application stays the same; this is structure only.
