# Split DispositionSupport into Kalender and entity lookups

Status: ready-for-agent

Blocked by:

Search words: DispositionSupport Kalender Lookups termin raum sprache personName TooManyPublicMethods

Where: `Theater\Disposition\DispositionSupport` — one class still holds Kalender/Zeit helpers (`z`, `datum`, `kalender`, `zeitraum`, `band`, `schnitt`) and Probe/Raum/Person/Sprache lookups (`raum`, `termin`, `sprache`, `personName`, `hatSprachfreigabe`) in `src/Theater/Disposition/DispositionSupport.php`.

Problem: Ticket 43 gathered both concerns out of procedural `dispo.php` into one support module on purpose. After the wrappers retired, that class is the shared calendar and lookup surface for Disposition, Rehearsal, Casting, Board, and HTTP. PHPMD TooManyPublicMethods is suppressed; the class docblock already names two jobs. A change to date validation and a change to Probe lookup still share one type.

Signal: Heat / leverage (call sites across ~15 Theater files) and Timing after ticket 79 — evidence: `DispositionSupport` suppressions and dual-job docblock; continues ticket 43. What the application does stays the same; only how the two jobs are named and grouped changes.

Continues: ticket 43 (Kalender + lookups gather into DispositionSupport).
