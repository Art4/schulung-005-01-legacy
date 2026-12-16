# Deepen RehearsalGuard by splitting the Prüflogik checks

Status: ready-for-agent
Blocked by:

Where: `src/RehearsalGuard.php` — `assertAllowed()` (from line 16), the body gathered in ticket 30 from `pruef()`.

Problem: Bestätigung, Raumbelegung, Personenverfügbarkeit and Übergangszeiten still sit in one method. PHPMD at default limits reports class complexity 67 and cyclomatic complexity 67 on `assertAllowed` (thresholds 50 / 10), with excessive method length. The gather moved the seam; the module is still shallow relative to the rules it hides.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (core booking Prüflogik) — evidence: `src/RehearsalGuard.php:9` / `:16`. Continues ticket 30.

Observable behaviour of the application stays the same; this is structure only.

## Comments
