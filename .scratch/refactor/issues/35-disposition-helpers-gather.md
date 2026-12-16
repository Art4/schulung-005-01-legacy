# Gather nummern and pausen behind one Disposition helpers module

Status: ready-for-agent
Blocked by:

Where: `src/dispo.php` — `nummern()` (from line 71) and `pausen()` (from line 175), plus the short helpers they lean on (`band`, `schnitt`, `aufruf`, `np`). Callers today include `RehearsalGuard`, `DispositionController::tagAction`, and freeze/`festschreiben` paths.

Problem: Person-slot expansion and pause/transition windows are still long procedural functions with short names beside thin wrappers. PHPMD at default limits reports cyclomatic complexity 23 on `nummern` and 14 on `pausen`. Ticket 30 deferred moving them when extracting `pruef`.

Signal: Understandability (PHPMD codesize) and Missing locality (logic that changes with Prüflogik still lives apart from `RehearsalGuard`) — evidence: `src/dispo.php:71`, `:175`. Continues ticket 30.

Observable behaviour of the application stays the same; this is structure only.

## Comments
