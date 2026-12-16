# Deepen Casting wechselAction into a clearer Besetzung module

Status: done
Blocked by:

Where: `src/casting.php` — method `wechselAction()` (from line 63) and nearby casting helpers/views (`src/casting-view.php`).

Problem: Role and cover changes for Besetzung sit in one branching method (PHPMD cyclomatic complexity 16, NPath 1520 at default limits) with short variables and mixed persistence. Cover and frozen-role rules are hard to follow next to the disposition path.

Signal: Understandability (PHPMD complexity on `wechselAction`) and Domain criticality (Besetzung / Sprachfreigabe path in Geschäftsregeln) — evidence: `src/casting.php:63`, PHPMD codesize at default limits. Untested: no unit test reaches casting.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **Deepened module:** `CastChange` in `src/CastChange.php` — one job: apply Besetzung changes that lived in `BesetzungController::wechselAction` (Einzelabdeckung, Stammbesetzung übernehmen/aufheben, Bond/Vampir check, cover/frozen_role for past probes, Sprachfreigabe + Prüflogik for future probes).
- **Seam:** `CastChange::apply(\PDO $db, MiniOrm $orm, array $form): int` — same inputs/outputs as `wechselAction($a)`.
- **Interface:** that one public method; `MiniOrm` / `Rolle` stay where they are and are passed in.
- **Locality:** move the body of `wechselAction` into the class; leave `wechselAction` as a one-line delegate. Leave `indexAction` and the ORM on the controller.
- **Tests that survive:** none today. New characterization tests at the seam.
- **Pin:** characterization tests on a temporary SQLite DB from `src/schema.sql` — at least: (1) `op=abdeckung` with Sprachfreigabe sets cover and returns the probe id; (2) activating Bond and Vampir together throws the existing conflict message. Kind: characterization. Equivalence script not chosen: seam returns an id / throws.
- **What changes and where:** add `src/CastChange.php`; slim `wechselAction` in `src/casting.php`; require the new class from `src/index.php`; add `tests/Integration/Casting/CastChangeTest.php`.
- **Slices:** (1) pin against `wechselAction` as it stands; (2) extract into `CastChange` with controller delegate; (3) Docker checks green.
- **Done when:** `docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; pinned Besetzung cases unchanged.
- **Decisions:** Default — transitional class beside `RehearsalGuard` (non-`Theater\`) for the same PHPStan/PHPMD reasons as ticket 30/31.
- **This merge request:** delivers the whole ticket together with ticket 31 on one branch (larger merge unit).

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Branch `refactor/31-32-disposition-cast-deepen` delivers the whole ticket (together with ticket 31).

Pin: characterization tests in `tests/Integration/Casting/CastChangeTest.php` (abdeckung with Sprachfreigabe; Bond/Vampir conflict; controller delegate). Committed before the extract.

Change: `src/CastChange.php` holds the former `wechselAction` body; `BesetzungController::wechselAction` is a one-line delegate; `src/index.php` requires the new class.

Checks (Docker): phpunit OK (10 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; coverage floor still 100 percent on src/Theater.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/31-32-disposition-cast-deepen`, then set tickets 31 and 32 `Status: done` and note the merge on both.

### Merged

Branch `refactor/31-32-disposition-cast-deepen` merged into `main` (local ff-only).
