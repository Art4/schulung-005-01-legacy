# Migrate HTTP controllers into Theater\ PSR-4

Status: ready-for-agent

Blocked by:

Search words: PSR-4 Theater controllers DispositionController BesetzungController Raumplan Aenderungs

Where: Un-namespaced controller and service classes still sitting in multi-class scripts at `src/mvc.php` (`DispositionController`), `src/casting.php` (`BesetzungController`), and `src/modern.php` (`RaumplanService`, `RaumplanController`, `AenderungsService`, `AenderungsController`). Composer already maps `Theater\\` → `src/Theater/`; ticket 75 moved the domain modules and left these controllers for a follow-up. Browser entry scripts and templates (`index.php`, `dispo-view*.php`, `casting-view.php`, `brett.php`) stay at the same paths.

Problem: `AppFront` and Integration tests still reach controllers only after hand-written `require_once` of those scripts. The controllers are the remaining class surface outside the PSR-4 map; leaving them at `src/` keeps `index.php` wired by includes and keeps PHPStan analysing them only via `scanFiles`.

Signal: Timing / missing locality relative to the PSR-4 goal — evidence: ticket 75 closed with “controllers/templates remain a follow-up”; `src/Theater/Http/AppFront.php` imports the global class names; `src/index.php` still `require_once`s `mvc.php`, `casting.php`, `modern.php`. What the application does (HTTP paths, status codes, HTML, SQL outcomes) stays the same.

Continues: ticket 75 (domain modules under Theater\).

## Comments
