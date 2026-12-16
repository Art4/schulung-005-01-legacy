# Retire thin bootstrap dispo.php global wrappers

Status: done

Blocked by:

Search words: bootstrap dispo wrappers retire global functions DispositionSupport RehearsalGuard

Where: `src/bootstrap/dispo.php` — every function is a one-line forwarder to `Theater\Disposition\*` or `Theater\Rehearsal\RehearsalGuard` (`z`, `kalender`, `band`, `pruef`, `aufruf`, `freigabe`, `raus`, `pausen`, …). Call sites in `src/Theater/` (about 18 files), controllers, templates’ neighbouring code, and Integration tests still invoke those globals.

Problem: Domain behaviour already lives under `Theater\`, but readers and static analysis still see a second, parallel API of global functions. Ticket 75 migrated the classes and left these wrappers on purpose; tickets 77–78 only moved files. Keeping both layers means every Disposition change risks updating the wrong surface, and PHPStan must `scanFiles` the wrappers so Theater code that still calls them analyses cleanly.

Signal: Timing / missing locality after the PSR-4 and document-root moves — evidence: `src/bootstrap/dispo.php` is entirely thin delegates; ticket 75 plan text said wrappers stay as thin delegates; callers such as `DayBoard`, `BesetzungList`, and `AppFront` still use `kalender` / `pruef` / `freigabe` instead of the classes. What the application does (HTTP paths, status codes, HTML, SQL outcomes) stays the same.

Continues: after tickets 75 and 78.

## Comments

<!-- continuous-refactoring:comment -->
Claimed by continuous-refactoring-run for leftover bootstrap cleanup after document-root (Driver round). Housekeeping 29 left alone (due 2026-12-23). Tickets 80–81 filed alongside; this run works 79 first (strongest Timing signal).

<!-- continuous-refactoring:comment -->
Plan

- **Deepened / retired module:** No new domain module — the deep modules already exist (`DispositionSupport`, `DispositionHelpers`, `DispositionLifecycle`, `DispositionPausen`, `RehearsalGuard`). What disappears is the shallow pass-through layer `src/bootstrap/dispo.php` (deletion test: complexity does not vanish, it stays in those classes). One job of this change: every former global call goes to the owning class method.
- **Seam:** Public methods already used by the wrappers — `DispositionSupport::{z,datum,kalender,band,schnitt,zeitraum,raum,termin,sprache,personName}`, `DispositionHelpers::{aufruf,nummern,np}`, `DispositionLifecycle::{freigabe,raus}`, `DispositionPausen::pausen`, `RehearsalGuard::assertAllowed` (was `pruef`).
- **Interface:** Class method signatures unchanged. Global function names are removed; callers gain `use` imports and `(new …)->…` or `$this->…` where the caller is the owning class.
- **Locality:** Only Disposition / Rehearsal / Board / Casting / Http call sites that used the wrappers change. `src/bootstrap/db.php` and `view.php` stay (tickets 80–81). Templates do not call these globals today.
- **Tests that survive:** Full Integration suite. Tests that assert wrapper ≡ module parity (`DispositionLifecycleTest` wrapper notes, `DispositionPausenTest` wrapper equality, `RehearsalGuardTest` viaWrapper, `DispositionSupportTest` kalender wrapper compare, `DispositionLifecyclePinTest` freigabe/raus/kalender via globals) drop the wrapper half and keep the class / behaviour pins.
- **Pin:** existing Integration suite for Disposition / Rehearsal / Board / Casting / Http that exercises the former wrapper call paths. Kind: characterization. Equivalence script not chosen: wrappers already delegate to the same methods; suite pins SQL/HTML outcomes.
- **What changes and where:**
  1. Rewrite every `src/Theater/` call site of the listed globals to the owning class (map above); inside the owning class use `$this->`.
  2. Update Integration tests: stop requiring `dispo.php`; remove wrapper-parity assertions; call class methods.
  3. Delete `src/bootstrap/dispo.php`; drop it from `public/index.php` requires and from `phpstan.neon` `scanFiles`.
- **Slices:** (1) confirm pin green on current tree. (2) rewrite Theater call sites + tests in one merge unit (mechanical pattern; larger unit preferred). (3) delete `dispo.php` + drop requires/scanFiles. (4) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor 100%; no `src/bootstrap/dispo.php`; no `function_exists` of the retired globals needed for app boot; browser URLs unchanged.
- **Decisions:** Default — `(new Class())->method()` at external call sites (matches existing `DispositionHelpers` / `CastChange` style); `$this->` inside the owning class. Default — deliver ticket 79 alone this MR (not batch 80–81); the call-site rewrite is already one reviewable kind of change. BC promise none → PHP global names go away; HTTP/HTML/SQL outcomes stay identical. Principle weighed: Strangler / locality — remove the transitional shallow layer left by ticket 75. No ADR-bar question.

<!-- continuous-refactoring:comment -->
Prepared branch (UNMERGED — leave for Driver): `refactor/79-retire-dispo-wrappers` at `c0cc20dbaeb3c970f53c260a9d4248f63f80db06`. Holds: every former `src/bootstrap/dispo.php` global call site in `src/Theater/` and Integration tests now uses `DispositionSupport` / `DispositionHelpers` / `DispositionLifecycle` / `DispositionPausen` / `RehearsalGuard::assertAllowed`; `dispo.php` deleted; dropped from `public/index.php` and `phpstan.neon` `scanFiles`. Wrapper-parity tests simplified to class behaviour pins. Tickets 80–81 filed (db.php / view.php gather) but not implemented here. Browser URLs unchanged.

**Checks (Docker):** phpunit OK (179 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (1014/1014 lines).

### Merged

Branch `refactor/79-retire-dispo-wrappers` merged into `main` (local ff-only).
