# Gather bootstrap view.php helpers into a Theater module

Status: ready-for-agent

Blocked by:

Search words: bootstrap view.php seite h linkTo dayPicker ViewHelpers templates

Where: `src/bootstrap/view.php` — procedural HTML helpers `val`, `h`, `linkTo`, `postTo`, `options`, `statusText`, `dayPicker`, `seite` (layout require). Used from `AppFront`, controllers, `templates/*.php`, and Integration pins that render HTML.

Problem: Page helpers sit outside `Theater\` as globals loaded only via `require_once`, while controllers and templates already live under clearer trees. Ticket 78 extracted layout markup into `templates/layout.php` but left the helper functions procedural. Callers cannot discover them through the Composer map, and PHPStan keeps them on `scanFiles`.

Signal: Timing / missing locality after the templates and document-root moves — evidence: `seite()` only wraps `templates/layout.php`; helpers are still free functions; `AppFront::brett` and controllers call `seite` / `val` / `kalender` across the bootstrap boundary. Observable HTML stays the same.

Continues: after tickets 77 and 78.
